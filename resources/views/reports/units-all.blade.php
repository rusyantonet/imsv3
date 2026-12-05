<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Detail Instalasi</title>
    @include('reports.style')
</head>
<body>
    <div id="footer">{{ $project }} &middot; Laporan detail instalasi &middot; Halaman <span class="pagenum"></span></div>

    <h1>Laporan Detail Instalasi</h1>
    <div class="muted">Project: {{ $project }}<br>Dibuat: {{ $generated }}</div>

    <h2>Cakupan laporan</h2>
    <table class="grid" style="width: 80%;">
        <tr>
            <th style="width: 55%;">Filter status</th>
            <td>{{ $filter['status'] ?? 'Semua' }}</td>
        </tr>
        <tr>
            <th>Pencarian</th>
            <td>{{ $filter['q'] !== '' ? $filter['q'] : '-' }}</td>
        </tr>
        <tr>
            <th>Unit sesuai filter</th>
            <td>{{ $matched }}</td>
        </tr>
        <tr>
            <th>Unit dilaporkan (punya data instalasi)</th>
            <td>{{ $reported }}</td>
        </tr>
        <tr>
            <th>Unit tanpa data instalasi (tidak disertakan)</th>
            <td>{{ $without_data }}</td>
        </tr>
    </table>

    @unless ($photos_included)
        <div class="notice">
            Foto tidak disertakan karena jumlah unit yang dilaporkan melebihi {{ $photo_unit_limit }}.
            Persempit dengan pencarian atau filter status untuk mendapatkan laporan berfoto.
        </div>
    @endunless

    <h2>Ringkasan status (unit sesuai filter)</h2>
    <table class="grid" style="width: 60%;">
        <tr>
            <th>Lengkap</th>
            <th>Sebagian</th>
            <th>Belum</th>
        </tr>
        <tr>
            <td>{{ $summary['lengkap'] }}</td>
            <td>{{ $summary['sebagian'] }}</td>
            <td>{{ $summary['belum'] }}</td>
        </tr>
    </table>

    <h2>Daftar unit</h2>
    <table class="grid">
        <thead>
            <tr>
                <th style="width: 8%;">No</th>
                <th style="width: 27%;">Unit</th>
                <th style="width: 25%;">Tipe</th>
                <th style="width: 15%;">Status</th>
                <th style="width: 25%;">Laporan detail</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($unit_list as $i => $row)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>{{ $row['unit_no'] }}</td>
                    <td>{{ $row['type'] ?: '-' }}</td>
                    <td><span class="badge s-{{ $row['status'] }}">{{ $row['status_label'] }}</span></td>
                    <td>{{ $row['has_data'] ? 'Ada' : 'Belum ada data instalasi' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    @foreach ($units as $u)
        <div class="unit-page">
            <h1>Unit {{ $u['unit']['unit_no'] }}</h1>
            <div class="muted">Project: {{ $project }}</div>

            @include('reports._unit', $u)
        </div>
    @endforeach
</body>
</html>
