@extends('layouts.app')

@section('title', 'Pemantauan K3 — VisioGuard HSE')

@section('content')
    <div class="mb-8 flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <p class="mb-2 text-xs font-bold uppercase tracking-[0.25em] text-cyan-600">HSE command center</p>
            <h1 class="text-3xl font-black tracking-tight text-slate-950 sm:text-4xl">Pemantauan Pelanggaran K3</h1>
        </div>
        <span class="inline-flex items-center gap-2 self-start rounded-full border border-cyan-200 bg-cyan-50 px-3 py-1.5 text-xs font-semibold text-cyan-700 sm:self-auto">
            <span class="h-2 w-2 animate-pulse rounded-full bg-cyan-500"></span>
            Live monitoring
        </span>
    </div>
    <p class="mb-6 text-sm text-slate-500">
        Deteksi APD dari kamera CCTV. Halaman menyegarkan data secara otomatis setiap 10 detik.
        <span id="last-refresh" class="font-medium text-slate-700"></span>
    </p>

    <div class="mb-8 grid gap-4 md:grid-cols-3">
        <div class="group relative overflow-hidden rounded-2xl border border-rose-100 bg-gradient-to-br from-white to-rose-50 p-5 shadow-sm shadow-rose-100/50">
            <div class="absolute -right-8 -top-8 h-24 w-24 rounded-full bg-rose-200/40 blur-2xl transition group-hover:scale-150"></div>
            <span class="relative text-xs font-bold uppercase tracking-wider text-rose-600">Pelanggaran hari ini</span>
            <strong class="relative mt-3 block text-4xl font-black text-slate-950">{{ $stats['today'] }}</strong>
        </div>
        <div class="group relative overflow-hidden rounded-2xl border border-amber-100 bg-gradient-to-br from-white to-amber-50 p-5 shadow-sm shadow-amber-100/50">
            <div class="absolute -right-8 -top-8 h-24 w-24 rounded-full bg-amber-200/40 blur-2xl transition group-hover:scale-150"></div>
            <span class="relative text-xs font-bold uppercase tracking-wider text-amber-600">Belum ditindak</span>
            <strong class="relative mt-3 block text-4xl font-black text-slate-950">{{ $stats['open'] }}</strong>
        </div>
        <div class="group relative overflow-hidden rounded-2xl border border-cyan-100 bg-gradient-to-br from-white to-cyan-50 p-5 shadow-sm shadow-cyan-100/50">
            <div class="absolute -right-8 -top-8 h-24 w-24 rounded-full bg-cyan-200/40 blur-2xl transition group-hover:scale-150"></div>
            <span class="relative text-xs font-bold uppercase tracking-wider text-cyan-600">Kamera aktif</span>
            <strong class="relative mt-3 block text-4xl font-black text-slate-950">{{ $stats['cameras'] }}</strong>
        </div>
    </div>

    <form method="GET" action="{{ $userRole = auth()->user()?->role === 'supervisor' ? route('hse.safety-violations.index') : route('admin.safety-violations.index') }}" class="mb-6 grid gap-4 rounded-2xl border border-slate-200 bg-white/80 p-5 shadow-sm backdrop-blur md:grid-cols-2 lg:grid-cols-5 lg:items-end">
        <label class="text-xs font-bold uppercase tracking-wider text-slate-500">
            <span class="mb-2 block">Kamera</span>
            <select class="w-full rounded-xl border-slate-200 bg-slate-50 px-3 py-2.5 text-sm text-slate-700 outline-none transition focus:border-cyan-500 focus:ring-2 focus:ring-cyan-100" name="camera_id">
                <option value="">Semua kamera</option>
                @foreach ($cameras as $camera)
                    <option value="{{ $camera->id }}" @selected((int) ($filters['camera_id'] ?? 0) === $camera->id)>
                        {{ $camera->name }}{{ $camera->location ? ' — '.$camera->location : '' }}
                    </option>
                @endforeach
            </select>
        </label>

        <label class="text-xs font-bold uppercase tracking-wider text-slate-500">
            <span class="mb-2 block">Dari tanggal</span>
            <input class="w-full rounded-xl border-slate-200 bg-slate-50 px-3 py-2.5 text-sm text-slate-700 outline-none transition focus:border-cyan-500 focus:ring-2 focus:ring-cyan-100" type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}">
        </label>

        <label class="text-xs font-bold uppercase tracking-wider text-slate-500">
            <span class="mb-2 block">Sampai tanggal</span>
            <input class="w-full rounded-xl border-slate-200 bg-slate-50 px-3 py-2.5 text-sm text-slate-700 outline-none transition focus:border-cyan-500 focus:ring-2 focus:ring-cyan-100" type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}">
        </label>

        <label class="text-xs font-bold uppercase tracking-wider text-slate-500">
            <span class="mb-2 block">Status</span>
            <select class="w-full rounded-xl border-slate-200 bg-slate-50 px-3 py-2.5 text-sm text-slate-700 outline-none transition focus:border-cyan-500 focus:ring-2 focus:ring-cyan-100" name="status">
                <option value="">Semua status</option>
                @foreach (\App\Models\SafetyViolation::STATUSES as $status)
                    <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ $status }}</option>
                @endforeach
            </select>
        </label>

        <div class="flex gap-2">
            <button type="submit" class="rounded-xl bg-slate-950 px-4 py-2.5 text-sm font-bold text-white shadow-lg shadow-slate-950/10 transition hover:-translate-y-0.5 hover:bg-cyan-600">Terapkan</button>
        <a href="{{ $userRole }}" class="rounded-xl bg-slate-100 px-4 py-2.5 text-sm font-bold text-slate-600 transition hover:bg-slate-200">Reset</a>
        </div>
    </form>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
    <table class="min-w-full divide-y divide-slate-200">
        <thead class="bg-slate-950">
            <tr>
                <th class="px-6 py-4 text-left text-xs font-bold uppercase tracking-wider text-slate-300">Waktu</th>
                <th class="px-6 py-4 text-left text-xs font-bold uppercase tracking-wider text-slate-300">Kamera</th>
                <th class="px-6 py-4 text-left text-xs font-bold uppercase tracking-wider text-slate-300">Jenis</th>
                <th class="px-6 py-4 text-left text-xs font-bold uppercase tracking-wider text-slate-300">Keyakinan</th>
                <th class="px-6 py-4 text-left text-xs font-bold uppercase tracking-wider text-slate-300">Status</th>
                <th class="px-6 py-4 text-left text-xs font-bold uppercase tracking-wider text-slate-300">Bukti</th>
            </tr>
        </thead>
        <tbody id="violation-rows">
            @forelse ($violations as $violation)
                <tr class="transition hover:bg-cyan-50/40">
                    <td class="whitespace-nowrap px-6 py-4 text-sm text-slate-500">{{ $violation->detected_at?->format('d M Y H:i') }}</td>
                    <td class="px-6 py-4 text-sm font-semibold text-slate-800">
                        {{ $violation->camera?->name ?? '-' }}
                        @if ($violation->camera?->location)
                            <span class="block text-xs font-normal text-slate-400">— {{ $violation->camera->location }}</span>
                        @endif
                    </td>
                    <td class="px-6 py-4"><span class="rounded-full bg-rose-100 px-2.5 py-1 text-xs font-bold text-rose-700">{{ $violation->violation_type }}</span></td>
                    <td class="px-6 py-4 text-sm font-semibold text-slate-700">{{ number_format((float) $violation->confidence * 100, 1) }}%</td>
                    <td class="px-6 py-4"><span class="rounded-full px-2.5 py-1 text-xs font-bold {{ $violation->status === 'open' ? 'bg-amber-100 text-amber-700' : ($violation->status === 'acknowledged' ? 'bg-blue-100 text-blue-700' : 'bg-emerald-100 text-emerald-700') }}">{{ $violation->status }}</span></td>
                    <td class="px-6 py-4">
                        @if ($violation->evidence_path)
                            <a href="#" class="font-semibold text-cyan-600 transition hover:text-cyan-800" data-path="{{ $violation->evidence_path }}">Lihat foto</a>
                        @else
                            -
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="px-6 py-10 text-center text-sm text-slate-500">Belum ada pelanggaran pada filter ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
    </div>

    <div class="mt-6">
        {{ $violations->links() }}
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            const rows = document.getElementById('violation-rows');
            const lastRefresh = document.getElementById('last-refresh');
            const endpoint = @json(route(auth()->user()?->role === 'supervisor' ? 'hse.safety-violations.data' : 'admin.safety-violations.data', request()->query()));

            const badge = (text, variant) => {
                const span = document.createElement('span');
                const colors = {
                    violation: 'bg-rose-100 text-rose-700',
                    open: 'bg-amber-100 text-amber-700',
                    acknowledged: 'bg-blue-100 text-blue-700',
                    resolved: 'bg-emerald-100 text-emerald-700',
                };
                span.className = 'rounded-full px-2.5 py-1 text-xs font-bold ' + (colors[variant] || colors.open);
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
                    td.classList.add('px-6', 'py-10', 'text-center', 'text-sm', 'text-slate-500');
                    const tr = document.createElement('tr');
                    tr.className = 'transition hover:bg-cyan-50/40';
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
