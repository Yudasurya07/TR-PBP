<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>KHS {{ $student->nim }} · SIAKAD</title>
    <style>
        @page { margin: 34px; }
        body { color: #26372e; font: 12px "DejaVu Sans", sans-serif; line-height: 1.5; }
        .header { border-bottom: 2px solid #2e7658; margin-bottom: 20px; padding-bottom: 12px; }
        .brand { color: #2e7658; font-size: 12px; font-weight: bold; letter-spacing: 1px; }
        h1 { font-size: 20px; margin: 8px 0 2px; }
        .muted { color: #718078; }
        .details { margin: 14px 0 20px; width: 100%; }
        .details td { padding: 4px 12px 4px 0; vertical-align: top; width: 50%; }
        table.grid { border-collapse: collapse; width: 100%; margin-top: 10px; }
        table.grid th, table.grid td { border-bottom: 1px solid #e5ebe7; padding: 8px 6px; text-align: left; }
        table.grid th { color: #718078; font-size: 9px; border-top: 1px solid #e5ebe7; background: #f6f8f7; }
        .summary { margin-top: 16px; padding: 10px 12px; background: #f3f8f4; border: 1px solid #dce9df; }
        .footer { border-top: 1px solid #e5ebe7; color: #718078; font-size: 9px; margin-top: 28px; padding-top: 10px; }
    </style>
</head>
<body>
    <header class="header">
        <div class="brand">SIAKAD · KARTU HASIL STUDI (KHS)</div>
        <h1>Kartu Hasil Studi</h1>
        <div class="muted">{{ $year ? "{$year->nama_tahun} · Semester {$year->semester}" : 'Tahun akademik berjalan' }}</div>
    </header>

    <table class="details">
        <tr>
            <td><span class="muted">Nama mahasiswa</span><br><strong>{{ $student->nama_lengkap }}</strong></td>
            <td><span class="muted">NIM</span><br><strong>{{ $student->nim }}</strong></td>
        </tr>
        <tr>
            <td><span class="muted">Program studi</span><br>{{ $faculty?->jenjang }} {{ $faculty?->nama_prodi ?? '—' }}</td>
            <td><span class="muted">Indeks Prestasi Semester (IPS)</span><br><strong>{{ $ips !== null ? number_format($ips, 2) : '—' }}</strong></td>
        </tr>
    </table>

    <table class="grid">
        <thead>
            <tr>
                <th>KODE</th>
                <th>MATA KULIAH</th>
                <th>SKS</th>
                <th>NILAI AKHIR</th>
                <th>HURUF</th>
                <th>MUTU</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($rows as $row)
                @php($grade = $row['grade'])
                <tr>
                    <td>{{ $row['kode_matkul'] }}</td>
                    <td><strong>{{ $row['nama_matkul'] }}</strong></td>
                    <td>{{ $row['sks'] }}</td>
                    <td>{{ $grade?->nilai_akhir ?? '—' }}</td>
                    <td><strong>{{ $grade?->nilai_huruf ?? '—' }}</strong></td>
                    <td>{{ $grade?->bobot_mutu ?? '—' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="summary">
        Total SKS semester: <strong>{{ $krs->total_sks }} SKS</strong> ·
        IPS: <strong>{{ $ips !== null ? number_format($ips, 2) : 'Belum tersedia' }}</strong>
    </div>

    <footer class="footer">Dicetak dari SIAKAD pada {{ now()->format('d/m/Y H:i') }}.</footer>
</body>
</html>
