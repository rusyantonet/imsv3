<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Rekap Instalasi</title>
    @include('reports.style')
</head>
<body>
    <div id="footer">{{ $project }} &middot; Halaman <span class="pagenum"></span></div>

    <h1>Rekap Instalasi</h1>
    <div class="muted">Project: {{ $project }}<br>Dibuat: {{ $generated }}</div>

    <h2>Ringkasan</h2>
    <table class="grid" style="width: 60%;">
        <tr>
            <th>Total unit</th>
            <th>Lengkap</th>
            <th>Sebagian</th>
            <th>Belum</th>
        </tr>
        <tr>
            <td>{{ $summary['total'] }}</td>
            <td>{{ $summary['lengkap'] }}</td>
            <td>{{ $summary['sebagian'] }}</td>
            <td>{{ $summary['belum'] }}</td>
        </tr>
    </table>

    <h2>Daftar unit</h2>

    @if (count($rows) === 0)
        <p class="muted">Belum ada unit aktif.</p>
    @else
        <table class="grid">
            <thead>
                <tr>
                    <th style="width: 7%;">No</th>
                    <th style="width: 20%;">Unit</th>
                    <th style="width: 20%;">Tipe</th>
                    <th style="width: 15%;">Tanggal</th>
                    <th style="width: 23%;">Progres</th>
                    <th style="width: 15%;">Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($rows as $i => $r)
                    <tr>
                        <td>{{ $i + 1 }}</td>
                        <td>{{ $r['unit_no'] }}</td>
                        <td>{{ $r['type'] ?: '-' }}</td>
                        <td>{{ $r['installed_at'] ?? '-' }}</td>
                        <td>
                            {{ $r['installed'] }}/{{ $r['target'] }}
                            @if ($r['not_required'] > 0)
                                <span class="muted">(+{{ $r['not_required'] }} tidak diperlukan)</span>
                            @endif
                        </td>
                        <td><span class="badge s-{{ $r['status'] }}">{{ $r['status_label'] }}</span></td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <p class="muted">Progres = device terpasang / target (device aktif dikurangi yang tidak diperlukan).</p>
    @endif
</body>
</html>
