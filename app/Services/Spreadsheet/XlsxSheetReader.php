<?php

namespace App\Services\Spreadsheet;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use RuntimeException;
use ZipArchive;

class XlsxSheetReader
{
    /**
     * Load all sheets (both visible & hidden) along with merged cell ranges.
     * Uses native ZipArchive + SimpleXML for `.xlsx` (fast, zero formula evaluation errors
     * on broken external links), falling back to PhpSpreadsheet for `.xls`.
     *
     * @return array<int, array{name: string, state: string, rows: array<int, array<string, string>>, merges: array<int, string>}>
     */
    public function loadWithMerges(string $filePath, bool $trimValues = true): array
    {
        if (! is_file($filePath)) {
            throw new RuntimeException("Berkas Excel tidak ditemukan: {$filePath}");
        }

        $zip = new ZipArchive;
        if ($zip->open($filePath) === true) {
            try {
                $wbXml = $zip->getFromName('xl/workbook.xml');
                $relsXml = $zip->getFromName('xl/_rels/workbook.xml.rels');
                if ($wbXml !== false && $relsXml !== false) {
                    return $this->parseXlsxZip($zip, $wbXml, $relsXml, $trimValues);
                }
            } finally {
                $zip->close();
            }
        }

        $reader = IOFactory::createReaderForFile($filePath);
        $reader->setReadDataOnly(! $trimValues);
        $spreadsheet = $reader->load($filePath);
        $sheetsOut = [];

        foreach ($spreadsheet->getWorksheetIterator() as $ws) {
            $rows = [];
            $maxRow = $ws->getHighestDataRow();
            $maxCol = Coordinate::columnIndexFromString($ws->getHighestDataColumn());
            for ($r = 1; $r <= $maxRow; $r++) {
                for ($c = 1; $c <= $maxCol; $c++) {
                    $colStr = Coordinate::stringFromColumnIndex($c);
                    $cell = $ws->getCellOrNull("{$colStr}{$r}");
                    if (! $cell) {
                        continue;
                    }
                    $v = $cell->getValue();
                    if (is_string($v) && str_starts_with($v, '=')) {
                        $v = $cell->getOldCalculatedValue();
                    }
                    if ($v !== null) {
                        $strVal = $trimValues ? trim((string) $v) : (string) $v;
                        if ($strVal !== '') {
                            $rows[$r][$colStr] = $strVal;
                        }
                    }
                }
            }
            $sheetsOut[] = [
                'name' => $ws->getTitle(),
                'state' => $ws->getSheetState(),
                'rows' => $rows,
                'merges' => array_values($ws->getMergeCells()),
            ];
        }
        $spreadsheet->disconnectWorksheets();

        return $sheetsOut;
    }

    /**
     * Load workbook sheets keyed by sheet name (`[sheetName => [rowInt => [colLetters => scalarValue]]]`).
     *
     * @return array<string, array<int, array<string, mixed>>>
     */
    public function loadAsSheetMap(string $filePath): array
    {
        $map = [];
        foreach ($this->loadWithMerges($filePath, trimValues: false) as $sheet) {
            $map[$sheet['name']] = $sheet['rows'];
        }

        return $map;
    }

    /**
     * @return array<int, array{name: string, state: string, rows: array<int, array<string, string>>, merges: array<int, string>}>
     */
    protected function parseXlsxZip(ZipArchive $zip, string $wbXml, string $relsXml, bool $trimValues): array
    {
        $sharedStrings = [];
        $ssXml = $zip->getFromName('xl/sharedStrings.xml');
        if ($ssXml !== false) {
            $ssDoc = $this->safeLoadXml($ssXml);
            if ($ssDoc !== null) {
                $ssDoc->registerXPathNamespace('m', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
                foreach ($ssDoc->xpath('//m:si') ?: [] as $si) {
                    $si->registerXPathNamespace('m', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
                    $parts = [];
                    foreach ($si->xpath('.//m:t') ?: [] as $tNode) {
                        $parts[] = (string) $tNode;
                    }
                    $sharedStrings[] = implode('', $parts);
                }
            }
        }

        $relsDoc = $this->safeLoadXml($relsXml);
        $relTargets = [];
        if ($relsDoc !== null) {
            foreach ($relsDoc->children() as $rel) {
                $attrs = $rel->attributes();
                $targetPath = ltrim((string) $attrs['Target'], '/');
                if (str_contains($targetPath, '..')) {
                    continue;
                }
                if (! str_starts_with($targetPath, 'xl/')) {
                    $targetPath = 'xl/'.$targetPath;
                }
                $relTargets[(string) $attrs['Id']] = $targetPath;
            }
        }

        $wbDoc = $this->safeLoadXml($wbXml);
        $sheetsOut = [];
        if ($wbDoc === null) {
            return $sheetsOut;
        }

        $wbDoc->registerXPathNamespace('m', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
        foreach ($wbDoc->xpath('//m:sheets/m:sheet') ?: [] as $shNode) {
            $attrs = $shNode->attributes();
            $rAttrs = $shNode->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships');
            $sheetName = (string) $attrs['name'];
            $state = (string) ($attrs['state'] ?? 'visible');
            $rid = (string) ($rAttrs['id'] ?? '');
            $target = $relTargets[$rid] ?? null;
            if (! $target) {
                continue;
            }

            $shXml = $zip->getFromName($target);
            if ($shXml === false) {
                continue;
            }

            $shDoc = $this->safeLoadXml($shXml);
            if ($shDoc === null) {
                continue;
            }

            $rows = [];
            if (isset($shDoc->sheetData->row)) {
                foreach ($shDoc->sheetData->row as $rowEl) {
                    $rNum = (int) $rowEl['r'];
                    foreach ($rowEl->c as $cEl) {
                        $ref = (string) $cEl['r'];
                        if (! preg_match('/^([A-Z]+)\d+$/', $ref, $cm)) {
                            continue;
                        }
                        $colLetters = $cm[1];
                        $type = (string) ($cEl['t'] ?? '');
                        $val = null;

                        if ($type === 's' && isset($cEl->v)) {
                            $idx = (int) ((string) $cEl->v);
                            $val = $sharedStrings[$idx] ?? null;
                        } elseif ($type === 'inlineStr' && isset($cEl->is)) {
                            $cEl->is->registerXPathNamespace('m', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
                            $parts = [];
                            foreach ($cEl->is->xpath('.//m:t') ?: [] as $tNode) {
                                $parts[] = (string) $tNode;
                            }
                            $val = implode('', $parts);
                        } elseif ($type === 'b' && isset($cEl->v)) {
                            $val = ((string) $cEl->v) === '1' ? 'TRUE' : 'FALSE';
                        } elseif (isset($cEl->v)) {
                            $val = (string) $cEl->v;
                        }

                        if ($val !== null) {
                            $normalized = $trimValues ? trim($val) : $val;
                            if ($normalized !== '') {
                                $rows[$rNum][$colLetters] = $normalized;
                            }
                        }
                    }
                }
            }

            $merges = [];
            if (isset($shDoc->mergeCells->mergeCell)) {
                foreach ($shDoc->mergeCells->mergeCell as $mc) {
                    $merges[] = (string) $mc['ref'];
                }
            }

            $sheetsOut[] = [
                'name' => $sheetName,
                'state' => $state,
                'rows' => $rows,
                'merges' => $merges,
            ];
        }

        return $sheetsOut;
    }

    protected function safeLoadXml(string $xml): ?\SimpleXMLElement
    {
        if (preg_match('/<!\s*(DOCTYPE|ENTITY)\b/i', substr($xml, 0, 4096))) {
            throw new RuntimeException('Berkas XML mengandung deklarasi DOCTYPE/ENTITY eksternal yang tidak diizinkan.');
        }

        $previous = libxml_use_internal_errors(true);
        try {
            $doc = simplexml_load_string($xml, \SimpleXMLElement::class, LIBXML_NONET | LIBXML_COMPACT);

            return $doc !== false ? $doc : null;
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }
}
