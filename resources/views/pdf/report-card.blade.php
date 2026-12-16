<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Rapor Peserta Didik SMK</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10.5px; color: #1e293b; line-height: 1.4; }
        .header { border-bottom: 2px solid #0B2D5C; padding-bottom: 8px; margin-bottom: 12px; }
        .header-table { width: 100%; border-collapse: collapse; margin: 0; }
        .header-table td { border: none; padding: 0; vertical-align: middle; }
        .header h2 { margin: 0; color: #0B2D5C; font-size: 14px; }
        table.data { width: 100%; border-collapse: collapse; margin-top: 6px; margin-bottom: 10px; }
        table.data th, table.data td { border: 1px solid #cbd5e1; padding: 5px 7px; text-align: left; }
        table.data th { background-color: #0B2D5C; color: #ffffff; font-size: 9.5px; }
        .section-title { font-weight: bold; margin-top: 10px; color: #0B2D5C; text-transform: uppercase; font-size: 10.5px; }
        .meta { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        .meta td { border: none; padding: 2px 5px; vertical-align: top; }
    </style>
</head>
<body>
    <div class="header">
        <table class="header-table">
            <tr>
                <td width="14%" style="text-align:left;">
                    @if(!empty($logoDataUri))
                        <img src="{{ $logoDataUri }}" alt="Logo Sekolah" style="max-height:56px; max-width:64px;">
                    @endif
                </td>
                <td width="72%" style="text-align:center;">
                    <h2>{{ $reportCard->school->name }}</h2>
                    <div><strong>LAPORAN HASIL BELAJAR (RAPOR) PESERTA DIDIK SMK — KURIKULUM MERDEKA</strong></div>
                    <div>NPSN: {{ $reportCard->school->npsn }} &bull; {{ $reportCard->school->address }}</div>
                </td>
                <td width="14%" style="text-align:right;">
                    @if(!empty($qrDataUri))
                        <img src="{{ $qrDataUri }}" alt="QR Verifikasi" style="width:54px; height:54px;">
                    @endif
                </td>
            </tr>
        </table>
    </div>

    <table class="meta">
        <tr>
            <td><strong>Nama Peserta Didik</strong></td><td>: {{ $reportCard->student->user->name }}</td>
            <td><strong>Kelas / Fase</strong></td><td>: {{ $reportCard->schoolClass->name }} / Fase {{ $reportCard->phase }}</td>
        </tr>
        <tr>
            <td><strong>NIS / NISN</strong></td><td>: {{ $reportCard->student->nis }} / {{ $reportCard->student->nisn }}</td>
            <td><strong>Tahun Ajaran</strong></td><td>: {{ $reportCard->academicYear->label }}</td>
        </tr>
        <tr>
            <td><strong>Kompetensi Keahlian</strong></td><td>: {{ $reportCard->student->major->name }} ({{ $reportCard->student->major->program_duration_years }} Tahun)</td>
            <td><strong>Token Verifikasi</strong></td><td>: {{ $reportCard->verification_token }}</td>
        </tr>
    </table>

    <div class="section-title">A. Kelompok Mata Pelajaran Umum</div>
    <table class="data">
        <thead><tr><th width="5%">No</th><th width="30%">Mata Pelajaran</th><th width="12%">Nilai Akhir</th><th>Capaian Kompetensi</th></tr></thead>
        <tbody>
            @forelse($groupedGrades['umum'] as $i => $g)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>{{ $g->courseClass->subject->name }}</td>
                    <td><strong>{{ $g->numeric_score }}</strong></td>
                    <td>{{ $g->competency_description }}</td>
                </tr>
            @empty
                <tr><td colspan="4">Belum ada nilai kelompok umum.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="section-title">B. Kelompok Mata Pelajaran Kejuruan</div>
    <table class="data">
        <thead><tr><th width="5%">No</th><th width="30%">Mata Pelajaran</th><th width="12%">Nilai Akhir</th><th>Capaian Kompetensi</th></tr></thead>
        <tbody>
            @forelse($groupedGrades['kejuruan'] as $i => $g)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>{{ $g->courseClass->subject->name }}</td>
                    <td><strong>{{ $g->numeric_score }}</strong></td>
                    <td>{{ $g->competency_description }}</td>
                </tr>
            @empty
                <tr><td colspan="4">Belum ada nilai kelompok kejuruan.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="section-title">C. Ekstrakurikuler &amp; Prestasi</div>
    <table class="data">
        <thead><tr><th width="35%">Kegiatan / Prestasi</th><th width="15%">Predikat / Tingkat</th><th>Keterangan</th></tr></thead>
        <tbody>
            @foreach(($reportCard->extracurriculars ?? []) as $ex)
                <tr>
                    <td>{{ $ex['name'] ?? '-' }}</td>
                    <td>{{ $ex['predicate'] ?? '-' }}</td>
                    <td>{{ $ex['notes'] ?? '-' }}</td>
                </tr>
            @endforeach
            @foreach(($reportCard->achievements ?? []) as $ach)
                <tr>
                    <td>Prestasi: {{ $ach['title'] ?? '-' }}</td>
                    <td>{{ $ach['level'] ?? '-' }}</td>
                    <td>-</td>
                </tr>
            @endforeach
            @if(empty($reportCard->extracurriculars) && empty($reportCard->achievements))
                <tr><td colspan="3">Tidak ada catatan ekstrakurikuler / prestasi tambahan.</td></tr>
            @endif
        </tbody>
    </table>

    @if($reportCard->pkl_summary)
        <div class="section-title">D. Praktik Kerja Lapangan (Terintegrasi VokaTrack)</div>
        <table class="data">
            <thead><tr><th>Mitra DU/DI</th><th>Lokasi</th><th>Lama (Bln)</th><th>Nilai</th><th>Predikat</th></tr></thead>
            <tbody>
                <tr>
                    <td>{{ $reportCard->pkl_summary['company'] ?? '-' }}</td>
                    <td>{{ $reportCard->pkl_summary['location'] ?? '-' }}</td>
                    <td>{{ $reportCard->pkl_summary['duration_months'] ?? '-' }}</td>
                    <td>{{ $reportCard->pkl_summary['score'] ?? '-' }}</td>
                    <td>{{ $reportCard->pkl_summary['predicate'] ?? '-' }}</td>
                </tr>
            </tbody>
        </table>
    @endif

    <div class="section-title">E. Ketidakhadiran &amp; Keputusan Akhir</div>
    <table class="data">
        <tr><td>Sakit: {{ $reportCard->sick_days }} hari</td><td>Izin: {{ $reportCard->permission_days }} hari</td><td>Tanpa Keterangan: {{ $reportCard->absent_days }} hari</td></tr>
        <tr><td colspan="3"><strong>Catatan Wali Kelas:</strong> {{ $reportCard->homeroom_notes }}</td></tr>
        <tr><td colspan="3"><strong>Keputusan:</strong> {{ strtoupper(str_replace('_', ' ', $reportCard->promotion_decision ?? '-')) }}</td></tr>
    </table>

    <table class="meta" style="margin-top: 18px;">
        <tr>
            <td width="38%">
                Wali Kelas,<br><br><br>
                <strong>{{ $reportCard->homeroomTeacher?->user?->name ?? '....................' }}</strong>
            </td>
            <td width="24%" style="text-align:center;">
                @if(!empty($qrDataUri))
                    <img src="{{ $qrDataUri }}" alt="QR Validasi" style="width:62px; height:62px;"><br>
                    <span style="font-size:8px; color:#475569;">Token: {{ $reportCard->verification_token }}</span>
                @endif
            </td>
            <td width="38%" style="text-align:right;">
                Kepala Sekolah,<br>
                @if(!empty($stampDataUri))
                    <img src="{{ $stampDataUri }}" alt="Stempel" style="max-height:42px; opacity:0.85;">
                @endif
                @if(!empty($signatureDataUri))
                    <img src="{{ $signatureDataUri }}" alt="TTD Kepsek" style="max-height:42px;">
                @else
                    <br><br>
                @endif
                <br>
                <strong>{{ $reportCard->school->headmaster_name ?? '....................' }}</strong>
                @if($reportCard->school->headmaster_nip)
                    <br><span style="font-size:9px;">NIP. {{ $reportCard->school->headmaster_nip }}</span>
                @endif
            </td>
        </tr>
    </table>
</body>
</html>
