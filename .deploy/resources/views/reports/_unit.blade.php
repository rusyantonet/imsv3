<h2>Informasi</h2>
<table class="grid">
    <tr>
        <th style="width: 22%;">Tipe</th>
        <td style="width: 28%;">{{ $unit['type'] ?: '-' }}</td>
        <th style="width: 22%;">Status</th>
        <td style="width: 28%;"><span class="badge s-{{ $status }}">{{ $status_label }}</span></td>
    </tr>
    <tr>
        <th>Tanggal instalasi</th>
        <td>{{ $installation['installed_at'] ?? '-' }}</td>
        <th>Progres</th>
        <td>
            {{ $progress['installed'] }}/{{ $progress['target'] }}
            @if ($progress['not_required'] > 0)
                <span class="muted">(+{{ $progress['not_required'] }} tidak diperlukan)</span>
            @endif
        </td>
    </tr>
    <tr>
        <th>Dibuat</th>
        <td>{{ $installation['created_at'] ?? '-' }}@if ($installation['created_by']) &middot; {{ $installation['created_by'] }}@endif</td>
        <th>Terakhir diubah</th>
        <td>{{ $installation['updated_at'] ?? '-' }}@if ($installation['updated_by']) &middot; {{ $installation['updated_by'] }}@endif</td>
    </tr>
</table>

<h2>Device</h2>

@if (count($rows) === 0)
    <p class="muted">Belum ada device aktif.</p>
@else
    <table class="grid">
        <thead>
            <tr>
                <th style="width: 24%;">Device</th>
                <th style="width: 17%;">Status</th>
                <th style="width: 27%;">Serial number</th>
                <th style="width: 32%;">Foto</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($rows as $d)
                <tr>
                    <td>{{ $d['name'] }}</td>
                    <td><span class="badge i-{{ $d['status_key'] }}">{{ $d['status_label'] }}</span></td>
                    <td>{{ $d['need_sn'] ? ($d['sn'] ?: '-') : '-' }}</td>
                    <td>
                        @if ($d['photo'])
                            <img src="{{ $d['photo'] }}" alt="Foto {{ $d['name'] }}" style="max-width: 170px; max-height: 120px;">
                        @elseif ($d['photo_skipped'] ?? false)
                            <span class="muted">Foto tidak disertakan</span>
                        @elseif ($d['photo_missing'])
                            <span class="muted">Foto tidak dapat ditampilkan</span>
                        @else
                            -
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endif

<h2>Riwayat penggantian</h2>

@if (count($replacements) === 0)
    <p class="muted">Belum ada penggantian untuk unit ini.</p>
@else
    <table class="grid">
        <thead>
            <tr>
                <th style="width: 14%;">Tanggal</th>
                <th style="width: 18%;">Device</th>
                <th style="width: 28%;">Serial number</th>
                <th style="width: 12%;">Alasan</th>
                <th style="width: 18%;">Catatan</th>
                <th style="width: 10%;">Oleh</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($replacements as $r)
                <tr>
                    <td>{{ $r['date'] ?? '-' }}</td>
                    <td>{{ $r['device'] }}</td>
                    <td>
                        @if ($r['old_sn'] || $r['new_sn'])
                            {{ $r['old_sn'] ?: '-' }} &rarr; {{ $r['new_sn'] ?: '-' }}
                        @else
                            -
                        @endif
                    </td>
                    <td>{{ $r['reason'] }}</td>
                    <td>{{ $r['note'] ?: '-' }}</td>
                    <td>{{ $r['by'] ?: '-' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endif
