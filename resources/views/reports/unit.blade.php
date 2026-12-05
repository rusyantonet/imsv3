<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Unit {{ $unit['unit_no'] }}</title>
    @include('reports.style')
</head>
<body>
    <div id="footer">{{ $project }} &middot; Unit {{ $unit['unit_no'] }} &middot; Halaman <span class="pagenum"></span></div>

    <h1>Laporan Unit {{ $unit['unit_no'] }}</h1>
    <div class="muted">Project: {{ $project }}<br>Dibuat: {{ $generated }}</div>

    @include('reports._unit')
</body>
</html>
