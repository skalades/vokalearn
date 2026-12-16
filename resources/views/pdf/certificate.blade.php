<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>E-Sertifikat Kompetensi</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; border: 10px solid #0B2D5C; padding: 28px 36px; text-align: center; color: #0B2D5C; }
        .badge { display: inline-block; background: #FBBF24; color: #0B2D5C; padding: 6px 18px; font-weight: bold; font-size: 12px; }
        h1 { font-size: 24px; margin: 12px 0 6px; }
        .name { font-size: 22px; font-weight: bold; margin: 12px 0; text-decoration: underline; }
        .footer-table { width: 100%; border-collapse: collapse; margin-top: 22px; }
        .footer-table td { border: none; vertical-align: middle; font-size: 10.5px; }
    </style>
</head>
<body>
    @if(!empty($logoDataUri))
        <img src="{{ $logoDataUri }}" alt="Logo Sekolah" style="max-height:54px; margin-bottom:8px;"><br>
    @endif
    <div class="badge">E-SERTIFIKAT KOMPETENSI KEJURUAN</div>
    <h1>{{ $certificate->school->name }}</h1>
    <p>Diberikan kepada:</p>
    <div class="name">{{ $certificate->student->user->name }}</div>
    <p>NISN: {{ $certificate->student->nisn }} &bull; Kompetensi Keahlian: {{ $certificate->major->name }}</p>
    <p style="margin-top: 14px;">Telah dinyatakan <strong>{{ strtoupper($certificate->predicate) }}</strong> pada sertifikasi:</p>
    <h2>{{ $certificate->title }}</h2>
    @if($certificate->competency_unit)
        <p>Unit Kompetensi: {{ $certificate->competency_unit }}</p>
    @endif

    <table class="footer-table">
        <tr>
            <td width="35%" style="text-align:left;">
                @if(!empty($qrDataUri))
                    <img src="{{ $qrDataUri }}" alt="QR Verifikasi" style="width:74px; height:74px;"><br>
                @endif
                <span style="font-size:9px; color:#475569;">Token QR: <strong>{{ $certificate->verification_token }}</strong></span>
            </td>
            <td width="30%" style="text-align:center;">
                <p>Diterbitkan pada<br><strong>{{ $certificate->issued_at?->format('d F Y') }}</strong></p>
            </td>
            <td width="35%" style="text-align:right;">
                Kepala Jurusan / Kepala Sekolah,<br>
                @if(!empty($stampDataUri))
                    <img src="{{ $stampDataUri }}" alt="Stempel" style="max-height:42px; opacity:0.85;">
                @endif
                @if(!empty($signatureDataUri))
                    <img src="{{ $signatureDataUri }}" alt="TTD" style="max-height:42px;">
                @else
                    <br><br>
                @endif
                <br>
                <strong>{{ $certificate->kajurApprover?->name ?? 'Kepala Jurusan' }}</strong>
            </td>
        </tr>
    </table>
</body>
</html>
