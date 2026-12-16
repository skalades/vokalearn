<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Eksekutif Kepala Sekolah</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #1e293b; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th, td { border: 1px solid #cbd5e1; padding: 7px; text-align: left; }
        th { background: #0B2D5C; color: #fff; }
    </style>
</head>
<body>
    <h2>Laporan Eksekutif Akademik — {{ $school->name }}</h2>
    <p>NPSN: {{ $school->npsn }} | Total Siswa Aktif: {{ $totalStudents }} | Rata-rata Nilai Akademik: {{ $avgScore }} | Tugas Dikumpulkan: {{ $submissionsCount ?? 0 }} | Ujian CBT Selesai: {{ $cbtCount ?? 0 }}</p>
    <table>
        <thead><tr><th>Kode</th><th>Jurusan</th><th>Durasi Program</th><th>Jumlah Kelas</th><th>Jumlah Siswa</th></tr></thead>
        <tbody>
            @foreach($majors as $m)
                <tr>
                    <td>{{ $m->code }}</td>
                    <td>{{ $m->name }}</td>
                    <td>{{ $m->program_duration_years }} Tahun</td>
                    <td>{{ $m->classes_count }}</td>
                    <td>{{ $m->students_count }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
