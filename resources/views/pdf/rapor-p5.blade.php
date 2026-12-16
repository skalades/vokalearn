<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Rapor P5 SMK</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1e293b; }
        .header { text-align: center; border-bottom: 2px solid #0B2D5C; padding-bottom: 8px; margin-bottom: 14px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #cbd5e1; padding: 6px 8px; text-align: left; }
        th { background-color: #0B2D5C; color: #ffffff; }
    </style>
</head>
<body>
    <div class="header">
        <h2>{{ $student->school->name }}</h2>
        <div>RAPOR PROJEK PENGUATAN PROFIL PELAJAR PANCASILA (P5)</div>
    </div>
    <p><strong>Nama:</strong> {{ $student->user->name }} | <strong>NISN:</strong> {{ $student->nisn }} | <strong>Kelas:</strong> {{ $student->currentClass?->name }} | <strong>Tahun Ajaran:</strong> {{ $activeYear->label }}</p>

    <table>
        <thead><tr><th>Tema & Judul Projek</th><th>Dimensi</th><th>Predikat</th><th>Catatan Proses</th></tr></thead>
        <tbody>
            @forelse($assessments as $a)
                <tr>
                    <td>
                        <strong>{{ $a->project->title }}</strong><br>
                        <small>{{ $a->project->theme }}</small>
                        @if(!empty($a->project->elements))
                            <br><small style="color:#475569;">Elemen: {{ implode(', ', $a->project->elements) }}</small>
                        @endif
                    </td>
                    <td>
                        @if(is_array($a->dimension_scores) && count($a->dimension_scores) > 0)
                            @foreach($a->dimension_scores as $dimName => $dimPred)
                                <div>{{ $dimName }}: <strong>{{ $dimPred }}</strong></div>
                            @endforeach
                        @else
                            {{ implode(', ', $a->project->dimensions ?? []) }}
                        @endif
                    </td>
                    <td><strong>{{ $a->predicate }}</strong> ({{ config("vokalearn.p5_predicates.{$a->predicate}") }})</td>
                    <td>{{ $a->notes ?? '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="4">Belum ada penilaian projek P5 pada semester ini.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
