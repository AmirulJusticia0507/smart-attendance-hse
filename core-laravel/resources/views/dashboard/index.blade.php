@extends('layouts.app')

@section('title', 'Dashboard — VisioGuard')

@section('content')
    <div class="mb-8">
        <p class="text-xs font-bold uppercase tracking-[0.25em] text-cyan-600">{{ strtoupper($user->role) }} workspace</p>
        <h1 class="mt-2 text-3xl font-black tracking-tight text-slate-950 sm:text-4xl">Selamat datang, {{ $user->name }}</h1>
        <p class="mt-2 text-sm text-slate-500">Panel ini menampilkan fitur yang sesuai dengan peran dan tanggung jawab Anda.</p>
    </div>

    @if (in_array($user->role, ['admin', 'hr'], true))
        <div class="grid gap-4 md:grid-cols-3">
            <a href="{{ route('admin.employees.index') }}" class="rounded-2xl border border-cyan-100 bg-gradient-to-br from-white to-cyan-50 p-6 shadow-sm transition hover:-translate-y-1 hover:shadow-lg"><span class="text-xs font-bold uppercase tracking-wider text-cyan-600">HR workspace</span><h2 class="mt-3 text-xl font-black text-slate-950">Kelola Karyawan</h2><p class="mt-2 text-sm text-slate-500">Data karyawan dan enrollment wajah.</p></a>
            <a href="{{ route('hse.safety-violations.index') }}" class="rounded-2xl border border-rose-100 bg-gradient-to-br from-white to-rose-50 p-6 shadow-sm transition hover:-translate-y-1 hover:shadow-lg"><span class="text-xs font-bold uppercase tracking-wider text-rose-600">Safety workspace</span><h2 class="mt-3 text-xl font-black text-slate-950">Dashboard HSE</h2><p class="mt-2 text-sm text-slate-500">Monitor pelanggaran dan kamera.</p></a>
        </div>
    @elseif ($user->role === 'supervisor')
        <a href="{{ route('hse.safety-violations.index') }}" class="block max-w-xl rounded-2xl border border-amber-100 bg-gradient-to-br from-white to-amber-50 p-6 shadow-sm transition hover:-translate-y-1 hover:shadow-lg"><span class="text-xs font-bold uppercase tracking-wider text-amber-600">Supervisor workspace</span><h2 class="mt-3 text-xl font-black text-slate-950">Pantau keselamatan kerja</h2><p class="mt-2 text-sm text-slate-500">Lihat pelanggaran K3 dan status tindak lanjut.</p></a>
    @else
        <div class="max-w-xl rounded-2xl border border-emerald-100 bg-gradient-to-br from-white to-emerald-50 p-6 shadow-sm"><span class="text-xs font-bold uppercase tracking-wider text-emerald-600">Employee workspace</span><h2 class="mt-3 text-xl font-black text-slate-950">Absensi Anda</h2><p class="mt-2 text-sm text-slate-500">{{ $attendance ? 'Absensi hari ini sudah tercatat.' : 'Belum ada absensi hari ini. Gunakan aplikasi iOS untuk check-in.' }}</p></div>
    @endif
@endsection
