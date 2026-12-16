<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Surat Panggilan Orang Tua</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #1e293b; line-height: 1.5; }
        .kop { text-align: center; border-bottom: 2px solid #0B2D5C; padding-bottom: 8px; margin-bottom: 18px; }
        table { width: 100%; border-collapse: collapse; margin: 12px 0; }
        th, td { border: 1px solid #cbd5e1; padding: 6px; font-size: 11px; }
    </style>
</head>
<body>
    <div class="kop">
        <h2 style="margin:0;">{{ $student->school->name }}</h2>
        <div>{{ $student->school->address }}</div>
    </div>
    <p><strong>Perihal:</strong> Panggilan Orang Tua / Wali Peserta Didik (Bimbingan Konseling)</p>
    <p>Kepada Yth. Orang Tua / Wali dari <strong>{{ $student->user->name }}</strong> ({{ $student->currentClass?->name }} / NISN {{ $student->nisn }}),</p>
    <p>Dengan hormat, berdasarkan catatan ketertiban sekolah (akumulasi poin pelanggaran: <strong>{{ $totalPoints }} poin</strong>), kami mengharapkan kehadiran Bapak/Ibu untuk pembinaan bersama Guru BK &amp; Wali Kelas.</p>
    <table>
        <thead><tr><th>Tanggal</th><th>Kategori</th><th>Poin</th><th>Keterangan</th></tr></thead>
        <tbody>
            @foreach($records as $r)
                <tr>
                    <td>{{ $r->record_date->format('d/m/Y') }}</td>
                    <td>{{ $r->category }}</td>
                    <td>{{ $r->points }}</td>
                    <td>{{ $r->notes }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
    <p style="margin-top: 24px;">Hormat kami,<br>Tim Guru Piket &amp; Bimbingan Konseling</p>
</body>
</html>
