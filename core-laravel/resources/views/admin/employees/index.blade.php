@extends('layouts.app')

@section('title', 'Karyawan — VisioGuard HR')

@section('content')
    <div class="mb-8">
        <h1 class="text-3xl font-bold tracking-tight text-slate-900">Data Karyawan</h1>
        <p class="mt-2 text-sm text-slate-500">Kelola pendaftaran wajah untuk verifikasi absensi biometrik.</p>
    </div>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
    <table class="min-w-full divide-y divide-slate-200">
        <thead class="bg-slate-50">
            <tr>
                <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Kode</th>
                <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Nama</th>
                <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Departemen</th>
                <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Status</th>
                <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Wajah</th>
                <th class="px-6 py-3"></th>
            </tr>
        </thead>
        <tbody>
            @forelse ($employees as $employee)
                <tr class="transition hover:bg-slate-50">
                    <td class="whitespace-nowrap px-6 py-4 text-sm font-medium text-slate-900">{{ $employee->employee_code }}</td>
                    <td class="whitespace-nowrap px-6 py-4 text-sm text-slate-700">{{ $employee->full_name }}</td>
                    <td class="whitespace-nowrap px-6 py-4 text-sm text-slate-500">{{ $employee->department ?? '-' }}</td>
                    <td class="whitespace-nowrap px-6 py-4 text-sm text-slate-500">{{ $employee->status }}</td>
                    <td>
                        @if ($employee->active_face_embeddings_count > 0)
                            <span class="rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-medium text-emerald-700">Terdaftar</span>
                        @else
                            <span class="rounded-full bg-amber-100 px-2.5 py-1 text-xs font-medium text-amber-700">Belum terdaftar</span>
                        @endif
                    </td>
                    <td class="px-6 py-4 text-right">
                        <a class="inline-flex rounded-lg bg-blue-600 px-3 py-2 text-xs font-semibold text-white shadow-sm transition hover:bg-blue-700" href="{{ route('admin.employees.face.create', $employee) }}">
                            Daftarkan Wajah
                        </a>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="px-6 py-8 text-center text-sm text-slate-500">Belum ada data karyawan.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
    </div>

    <div class="mt-4">
        {{ $employees->links() }}
    </div>
@endsection
