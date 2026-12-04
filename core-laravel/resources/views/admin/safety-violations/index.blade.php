@extends('layouts.app')

@section('title', 'Pemantauan K3 — VisioGuard HSE')

@section('content')
    <h1>Pemantauan Pelanggaran K3</h1>
    <p class="muted">
        Deteksi APD dari kamera CCTV. Halaman menyegarkan data secara otomatis setiap 10 detik.
        <span id="last-refresh" class="muted"></span>
    </p>

    <div class="stats">
        <div class="stat">
            <span class="stat-label">Pelanggaran hari ini</span>
            <strong>{{ $stats['today'] }}</strong>
        </div>
        <div class="stat">
            <span class="stat-label">Belum ditindak</span>
            <strong>{{ $stats['open'] }}</strong>
        </div>
        <div class="stat">
            <span class="stat-label">Kamera aktif</span>
            <strong>{{ $stats['cameras'] }}</strong>
        </div>
    </div>

    <form method="GET" action="{{ route('admin.safety-violations.index') }}" class="filters">
        <label>
            Kamera
            <select name="camera_id">
                <option value="">Semua kamera</option>
                @foreach ($cameras as $camera)
                    <option value="{{ $camera->id }}" @selected((int) ($filters['camera_id'] ?? 0) === $camera->id)>
                        {{ $camera->name }}{{ $camera->location ? ' — '.$camera->location : '' }}
                    </option>
                @endforeach
            </select>
        </label>

        <label>
            Dari tanggal
            <input type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}">
        </label>

        <label>
            Sampai tanggal
            <input type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}">
        </label>

        <label>
            Status
            <select name="status">
                <option value="">Semua status</option>
                @foreach (\App\Models\SafetyViolation::STATUSES as $status)
                    <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ $status }}</option>
                @endforeach
            </select>
        </label>

        <button type="submit" class="btn">Terapkan</button>
        <a href="{{ route('admin.safety-violations.index') }}" class="btn btn-secondary">Reset</a>
    </form>

    <table>
        <thead>
            <tr>
                <th>Waktu</th>
                <th>Kamera</th>
                <th>Jenis</th>
                <th>Keyakinan</th>
                <th>Status</th>
                <th>Bukti</th>
            </tr>
        </thead>
        <tbody id="violation-rows">
            @forelse ($violations as $violation)
                <tr>
                    <td>{{ $violation->detected_at?->format('d M Y H:i') }}</td>
                    <td>
                        {{ $violation->camera?->name ?? '-' }}
                        @if ($violation->camera?->location)
                            <span class="muted">— {{ $violation->camera->location }}</span>
                        @endif
                    </td>
                    <td><span class="badge badge-violation">{{ $violation->violation_type }}</span></td>
                    <td>{{ number_format((float) $violation->confidence * 100, 1) }}%</td>
                    <td><span class="badge badge-{{ $violation->status }}">{{ $violation->status }}</span></td>
                    <td>
                        @if ($violation->evidence_path)
                            <a href="#" class="evidence-link" data-path="{{ $violation->evidence_path }}">Lihat foto</a>
                        @else
                            -
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="muted">Belum ada pelanggaran pada filter ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div style="margin-top:1rem;">
        {{ $violations->links() }}
    </div>
@endsection

@push('styles')
    <style>
        .stats { display: flex; gap: 1rem; margin: 1.5rem 0; flex-wrap: wrap; }
        .stat { background: #fff; border-radius: .5rem; padding: 1rem 1.25rem; min-width: 160px; box-shadow: 0 1px 2px rgba(0,0,0,.06); }
        .stat-label { display: block; color: #6b7280; font-size: .8rem; text-transform: uppercase; }
        .stat strong { font-size: 1.6rem; }
        .filters { display: flex; gap: .75rem; flex-wrap: wrap; align-items: end; margin-bottom: 1rem; }
        .filters label { display: flex; flex-direction: column; font-size: .8rem; color: #6b7280; gap: .25rem; }
        .filters select, .filters input { padding: .45rem .6rem; border: 1px solid #d1d5db; border-radius: .375rem; }
        .badge-violation { background: #fee2e2; color: #991b1b; }
        .badge-open { background: #fef3c7; color: #92400e; }
        .badge-acknowledged { background: #dbeafe; color: #1e40af; }
        .badge-resolved { background: #dcfce7; color: #166534; }
    </style>
@endpush

@push('scripts')
    <script>
        (function () {
            const rows = document.getElementById('violation-rows');
            const lastRefresh = document.getElementById('last-refresh');
            const endpoint = @json(route('admin.safety-violations.data', request()->query()));

            const badge = (text, variant) => {
                const span = document.createElement('span');
                span.className = 'badge badge-' + variant;
                span.textContent = text;
                return span;
            };

            const cell = (content) => {
                const td = document.createElement('td');
                if (content instanceof Node) {
                    td.appendChild(content);
                } else {
                    td.textContent = content ?? '-';
                }
                return td;
            };

            const render = (items) => {
                rows.replaceChildren();

                if (!items.length) {
                    const td = cell('Belum ada pelanggaran pada filter ini.');
                    td.colSpan = 6;
                    td.classList.add('muted');
                    const tr = document.createElement('tr');
                    tr.appendChild(td);
                    rows.appendChild(tr);
                    return;
                }

                items.forEach((item) => {
                    const tr = document.createElement('tr');
                    tr.appendChild(cell(item.detected_at_label));
                    tr.appendChild(cell(item.camera ? item.camera + (item.location ? ' — ' + item.location : '') : '-'));
                    tr.appendChild(cell(badge(item.violation_type, 'violation')));
                    tr.appendChild(cell((item.confidence * 100).toFixed(1) + '%'));
                    tr.appendChild(cell(badge(item.status, item.status)));

                    const evidence = document.createElement('td');
                    if (item.evidence_url) {
                        const link = document.createElement('a');
                        link.href = item.evidence_url;
                        link.target = '_blank';
                        link.rel = 'noopener';
                        link.textContent = 'Lihat foto';
                        evidence.appendChild(link);
                    } else {
                        evidence.textContent = '-';
                    }
                    tr.appendChild(evidence);

                    rows.appendChild(tr);
                });
            };

            const refresh = async () => {
                try {
                    const response = await fetch(endpoint, {
                        headers: { 'Accept': 'application/json' },
                    });
                    if (!response.ok) {
                        return;
                    }
                    const payload = await response.json();
                    render(payload.data || []);
                    lastRefresh.textContent = 'Diperbarui ' + new Date(payload.generated_at).toLocaleTimeString('id-ID');
                } catch (error) {
                    console.warn('Gagal menyegarkan data pelanggaran', error);
                }
            };

            setInterval(refresh, 10000);
            refresh();
        })();
    </script>
@endpush
