<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Hasil Belajar - {{ $meta['student_name'] }}</title>
    @php
        $totalSubjects = count($groupedGrades['umum'] ?? []) + count($groupedGrades['kejuruan'] ?? []);
        $isDense = $totalSubjects >= 13;
    @endphp
    <style>
        @page {
            size: A4 portrait;
            margin: {{ $isDense ? '29.5mm 10mm 9mm 10mm' : '31mm 10mm 10mm 10mm' }};
        }
        body {
            font-family: Helvetica, Arial, DejaVu Sans, sans-serif;
            font-size: 8.6pt;
            color: #000000;
            line-height: 1.2;
            margin: 0;
            padding: 0;
        }
        .page-header {
            position: fixed;
            top: {{ $isDense ? '-20.5mm' : '-21.5mm' }};
            left: 0;
            right: 0;
            height: 19mm;
        }
        table.student-meta {
            width: 100%;
            border-collapse: collapse;
            font-size: 8.8pt;
        }
        table.student-meta td {
            border: none;
            padding: 0.9pt 2pt;
            vertical-align: top;
        }
        table.student-meta td.meta-left-val {
            padding-right: 12pt;
        }
        .student-name {
            font-weight: bold;
            font-style: italic;
        }
        table.section-heading {
            width: 100%;
            border-collapse: collapse;
            margin-top: 6pt;
            margin-bottom: 2.5pt;
        }
        table.section-heading.first {
            margin-top: 0;
        }
        table.section-heading td {
            border: none;
            padding: 0;
            font-weight: bold;
            font-size: 9pt;
            vertical-align: top;
        }
        td.sec-letter {
            width: 15pt;
        }
        .indented {
            margin-left: 15pt;
        }
        table.rapor-table {
            width: 100%;
            border-collapse: collapse;
            font-size: {{ $isDense ? '7.65pt' : '8.1pt' }};
        }
        table.rapor-table th,
        table.rapor-table td {
            border: 0.65pt solid #000000;
            padding: {{ $isDense ? '1.8pt 4.5pt' : '2.4pt 4.5pt' }};
            vertical-align: middle;
        }
        table.rapor-table tr.subject-row {
            page-break-inside: avoid;
        }
        table.rapor-table th {
            font-weight: bold;
            text-align: center;
            background-color: #ffffff;
            padding: {{ $isDense ? '3.2pt 4.5pt' : '4pt 4.5pt' }};
            white-space: nowrap;
        }
        table.rapor-table td.group-header {
            font-weight: bold;
            text-align: left;
            padding: {{ $isDense ? '2.5pt 4.5pt' : '3.2pt 4.5pt' }};
            background-color: #ffffff;
        }
        .center {
            text-align: center;
        }
        .left {
            text-align: left;
        }
        table.rapor-table td.comp-td {
            padding: 0;
            vertical-align: middle;
        }
        .comp-top {
            padding: {{ $isDense ? '1.6pt 4.5pt' : '2.1pt 4.5pt' }};
            border-bottom: 0.65pt solid #000000;
            line-height: {{ $isDense ? '1.13' : '1.17' }};
            text-align: left;
        }
        .comp-bottom {
            padding: {{ $isDense ? '1.6pt 4.5pt' : '2.1pt 4.5pt' }};
            line-height: {{ $isDense ? '1.13' : '1.17' }};
            text-align: left;
        }
        table.rapor-table.page2-table {
            font-size: 8.1pt;
        }
        table.rapor-table.page2-table th {
            padding: 4pt 4.5pt;
        }
        table.rapor-table.page2-table td {
            padding: 2.4pt 4.5pt;
        }
        table.attendance-box {
            width: 46%;
            border-collapse: collapse;
            border: 0.65pt solid #000000;
            font-size: 8.5pt;
        }
        table.attendance-box td {
            padding: 2.4pt 6pt;
            border: none;
        }
        table.attendance-box td.att-val {
            border-left: 0.65pt solid #000000;
            text-align: center;
            width: 34%;
        }
        .promotion-box {
            border: 0.65pt solid #000000;
            padding: 5pt 8pt;
            font-size: 8.8pt;
            min-height: 13pt;
        }
        table.signature-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 14pt;
            font-size: 8.8pt;
        }
        table.signature-table td {
            border: none;
            padding: 1pt 2pt;
            vertical-align: top;
        }
        .sig-space {
            height: 42pt;
        }
        .page-break {
            page-break-before: always;
        }
    </style>
</head>
<body>
    <div class="page-header">
        <table class="student-meta">
            <tr>
                <td width="14%">Nama</td>
                <td width="2%">:</td>
                <td width="46%" class="meta-left-val student-name">{{ mb_strtoupper($meta['student_name']) }}</td>
                <td width="15%">Kelas</td>
                <td width="2%">:</td>
                <td width="21%">{{ $meta['class_name'] }}</td>
            </tr>
            <tr>
                <td>NIS/NISN</td>
                <td>:</td>
                <td class="meta-left-val">{{ $meta['nis'] }} &nbsp;&nbsp;/&nbsp; {{ $meta['nisn'] }}</td>
                <td>Fase</td>
                <td>:</td>
                <td>{{ $meta['phase'] }}</td>
            </tr>
            <tr>
                <td>Nama Sekolah</td>
                <td>:</td>
                <td class="meta-left-val">{{ $meta['school_name'] }}</td>
                <td>Semester</td>
                <td>:</td>
                <td>{{ $meta['semester_label'] }}</td>
            </tr>
            <tr>
                <td>Alamat</td>
                <td>:</td>
                <td class="meta-left-val">{{ $meta['school_address'] }}</td>
                <td>Tahun Pelajaran</td>
                <td>:</td>
                <td>{{ $meta['academic_year'] }}</td>
            </tr>
        </table>
    </div>

    {{-- HALAMAN 1: A. NILAI AKADEMIK --}}
    <table class="section-heading first">
        <tr>
            <td class="sec-letter">A.</td>
            <td>Nilai Akademik</td>
        </tr>
    </table>

    <div class="indented">
        <table class="rapor-table">
            <thead>
                <tr>
                    <th colspan="2" width="39.5%">Mata Pelajaran</th>
                    <th width="10.5%">Nilai Akhir</th>
                    <th width="50%">Capaian Kompetensi</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td colspan="4" class="group-header">A. Kelompok Umum</td>
                </tr>
                @forelse($groupedGrades['umum'] as $i => $g)
                    @php
                        [$strength, $guidance] = $service->splitCompetencyDescriptions($g);
                        $subjectLabel = $service->raporSubjectLabel($g->courseClass?->subject);
                        $scoreDisplay = is_numeric($g->numeric_score) ? (int) round((float) $g->numeric_score) : '-';
                    @endphp
                    <tr class="subject-row">
                        <td width="3.8%" class="center">{{ $i + 1 }}</td>
                        <td width="35.7%" class="left">{{ $subjectLabel }}</td>
                        <td width="10.5%" class="center">{{ $scoreDisplay }}</td>
                        <td width="50%" class="comp-td">
                            <div class="comp-top">{!! $strength !== '' ? e($strength) : '&nbsp;' !!}</div>
                            <div class="comp-bottom">{!! $guidance !== '' ? e($guidance) : '&nbsp;' !!}</div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="center">Belum ada nilai kelompok umum.</td>
                    </tr>
                @endforelse

                <tr>
                    <td colspan="4" class="group-header">B. Kelompok Kejuruan</td>
                </tr>
                @forelse($groupedGrades['kejuruan'] as $i => $g)
                    @php
                        [$strength, $guidance] = $service->splitCompetencyDescriptions($g);
                        $subjectLabel = $service->raporSubjectLabel($g->courseClass?->subject);
                        $scoreDisplay = is_numeric($g->numeric_score) ? (int) round((float) $g->numeric_score) : '-';
                    @endphp
                    <tr class="subject-row">
                        <td width="3.8%" class="center">{{ $i + 1 }}</td>
                        <td width="35.7%" class="left">{{ $subjectLabel }}</td>
                        <td width="10.5%" class="center">{{ $scoreDisplay }}</td>
                        <td width="50%" class="comp-td">
                            <div class="comp-top">{!! $strength !== '' ? e($strength) : '&nbsp;' !!}</div>
                            <div class="comp-bottom">{!! $guidance !== '' ? e($guidance) : '&nbsp;' !!}</div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="center">Belum ada nilai kelompok kejuruan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- HALAMAN 2: PKL, EKSTRAKURIKULER, KETIDAKHADIRAN, KENAIKAN KELAS, TANDA TANGAN --}}
    <div class="page-break"></div>

    @php
        $rawPkl = $reportCard->pkl_summary;
        $pklRows = [];
        if (is_array($rawPkl) && !empty($rawPkl)) {
            $pklRows = isset($rawPkl[0]) && is_array($rawPkl[0]) ? $rawPkl : [$rawPkl];
        }
        $pklRowCount = max(3, count($pklRows));

        $extraRows = is_array($reportCard->extracurriculars) ? array_values($reportCard->extracurriculars) : [];
        foreach (($reportCard->achievements ?? []) as $ach) {
            if (!empty($ach['title'])) {
                $extraRows[] = [
                    'name' => 'Prestasi: ' . $ach['title'],
                    'predicate' => $ach['level'] ?? '-',
                    'notes' => '-',
                ];
            }
        }
        $extraRowCount = max(3, count($extraRows));
    @endphp

    <table class="section-heading first">
        <tr>
            <td class="sec-letter">B.</td>
            <td>Praktik Kerja Lapangan</td>
        </tr>
    </table>
    <div class="indented">
        <table class="rapor-table page2-table">
            <thead>
                <tr>
                    <th width="6%">NO</th>
                    <th width="36%">Mitra DU/DI</th>
                    <th width="20%">Lokasi</th>
                    <th width="16%">Lamanya (Bulan)</th>
                    <th width="22%">Keterangan</th>
                </tr>
            </thead>
            <tbody>
                @for($idx = 0; $idx < $pklRowCount; $idx++)
                    @php $pkl = $pklRows[$idx] ?? null; @endphp
                    <tr>
                        <td class="center">{{ $idx + 1 }}</td>
                        <td>{!! !empty($pkl['company']) ? e($pkl['company']) : '&nbsp;' !!}</td>
                        <td>{!! !empty($pkl['location']) ? e($pkl['location']) : '&nbsp;' !!}</td>
                        <td class="center">{!! isset($pkl['duration_months']) && $pkl['duration_months'] !== '' ? e((string) $pkl['duration_months']) : '&nbsp;' !!}</td>
                        <td>{!! !empty($pkl['notes'] ?? ($pkl['predicate'] ?? null)) ? e($pkl['notes'] ?? $pkl['predicate']) : '&nbsp;' !!}</td>
                    </tr>
                @endfor
            </tbody>
        </table>
    </div>

    <table class="section-heading" style="margin-top: 10pt;">
        <tr>
            <td class="sec-letter">C.</td>
            <td>Ekstrakurikuler</td>
        </tr>
    </table>
    <div class="indented">
        <table class="rapor-table page2-table">
            <thead>
                <tr>
                    <th width="6%">No.</th>
                    <th width="36%">Kegiatan Ekstrakurikuler</th>
                    <th width="16%">Predikat</th>
                    <th width="42%">Keterangan</th>
                </tr>
            </thead>
            <tbody>
                @for($idx = 0; $idx < $extraRowCount; $idx++)
                    @php $ex = $extraRows[$idx] ?? null; @endphp
                    <tr>
                        <td class="center">{{ $idx + 1 }}</td>
                        <td>{!! !empty($ex['name']) ? e($ex['name']) : '&nbsp;' !!}</td>
                        <td class="center">{!! !empty($ex['predicate']) ? e($ex['predicate']) : '&nbsp;' !!}</td>
                        <td>{!! !empty($ex['notes']) ? e($ex['notes']) : '&nbsp;' !!}</td>
                    </tr>
                @endfor
            </tbody>
        </table>
    </div>

    <table class="section-heading" style="margin-top: 10pt;">
        <tr>
            <td class="sec-letter">D.</td>
            <td>Ketidakhadiran</td>
        </tr>
    </table>
    <div class="indented">
        <table class="attendance-box">
            <tr>
                <td>Sakit</td>
                <td class="att-val">{{ (int) $reportCard->sick_days }} &nbsp; hari</td>
            </tr>
            <tr>
                <td>Izin</td>
                <td class="att-val">{{ (int) $reportCard->permission_days }} &nbsp; hari</td>
            </tr>
            <tr>
                <td>Tanpa Keterangan</td>
                <td class="att-val">{{ (int) $reportCard->absent_days }} &nbsp; hari</td>
            </tr>
        </table>
    </div>

    @if($meta['show_promotion_box'])
        <table class="section-heading" style="margin-top: 10pt;">
            <tr>
                <td class="sec-letter">E.</td>
                <td>{{ $meta['promotion_heading'] }}</td>
            </tr>
        </table>
        <div class="indented">
            <div class="promotion-box">
                {!! $meta['promotion_text'] !== '' ? e($meta['promotion_text']) : '&nbsp;' !!}
            </div>
        </div>
    @endif

    <div class="indented">
        <table class="signature-table">
            <tr>
                <td width="58%">&nbsp;</td>
                <td width="42%">
                    @if(!empty($meta['issued_date_label']))
                        {{ $meta['issued_place'] }}, {{ $meta['issued_date_label'] }}
                    @else
                        {{ $meta['issued_place'] }}, ..........................
                    @endif
                </td>
            </tr>
            <tr>
                <td>Mengetahui,</td>
                <td>&nbsp;</td>
            </tr>
            <tr>
                <td>Orang Tua/Wali,</td>
                <td>Wali Kelas,</td>
            </tr>
            <tr>
                <td class="sig-space">&nbsp;</td>
                <td class="sig-space" style="vertical-align: bottom;">
                    @if(!empty($homeroomSignatureDataUri))
                        <img src="{{ $homeroomSignatureDataUri }}" alt="TTD Wali Kelas" style="max-height: 38pt; max-width: 140pt;">
                    @endif
                </td>
            </tr>
            <tr>
                <td>.......................................................</td>
                <td><strong>{{ $meta['homeroom_name'] }}</strong></td>
            </tr>
            <tr>
                <td>&nbsp;</td>
                <td>NIP. {{ $meta['homeroom_nip'] ?? '' }}</td>
            </tr>
        </table>

        <table class="signature-table" style="margin-top: 10pt;">
            <tr>
                <td width="30%">&nbsp;</td>
                <td width="45%" style="text-align: left; padding-left: 24pt;">
                    Mengetahui,<br>
                    {{ $meta['headmaster_title'] }},
                    @if(!empty($stampDataUri) || !empty($signatureDataUri))
                        <div style="position: relative; height: 42pt; width: 150pt; padding-top: 2pt;">
                            @if(!empty($stampDataUri))
                                <img src="{{ $stampDataUri }}" alt="Stempel" style="position: absolute; left: -12pt; top: 1pt; max-height: 40pt; max-width: 56pt; opacity: 0.85;">
                            @endif
                            @if(!empty($signatureDataUri))
                                <img src="{{ $signatureDataUri }}" alt="TTD Kepsek" style="position: absolute; left: 16pt; top: 2pt; max-height: 38pt; max-width: 120pt;">
                            @endif
                        </div>
                    @else
                        <div class="sig-space">&nbsp;</div>
                    @endif
                    <strong>{{ $meta['headmaster_name'] }}</strong><br>
                    NIP. {{ $meta['headmaster_nip'] ?? '' }}
                </td>
                <td width="25%">&nbsp;</td>
            </tr>
        </table>
    </div>
</body>
</html>
