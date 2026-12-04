@extends('layouts.app')

@section('title', 'Pendaftaran Wajah — VisioGuard HR')

@section('content')
    <h1 class="text-3xl font-bold tracking-tight text-slate-900">Pendaftaran Wajah</h1>
    <p class="mt-2 text-sm text-slate-500">
        Karyawan: <strong>{{ $employee->full_name }}</strong> ({{ $employee->employee_code }})
    </p>

    <div class="mt-6 max-w-xl rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
        <form method="POST" action="{{ route('admin.employees.face.store', $employee) }}" enctype="multipart/form-data">
            @csrf

            <label class="text-sm font-medium text-slate-700" for="photo">Foto wajah (JPG/PNG, maks. 5 MB)</label>
            <input class="mt-2 block w-full rounded-lg border border-slate-300 p-2 text-sm file:mr-4 file:rounded-md file:border-0 file:bg-blue-50 file:px-3 file:py-2 file:font-medium file:text-blue-700" id="photo" type="file" name="photo" accept="image/jpeg,image/png" required>

            <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700">Simpan Wajah</button>
            <a href="{{ route('admin.employees.index') }}" class="ml-2 rounded-lg bg-slate-100 px-4 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-200">Batal</a>
        </form>
    </div>

    <h2 class="mt-10 text-xl font-bold text-slate-900">Riwayat Embedding</h2>
    <div class="mt-4 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
    <table class="min-w-full divide-y divide-slate-200">
        <thead class="bg-slate-50">
            <tr>
                <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">#</th>
                <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Model</th>
                <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Kualitas</th>
                <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Status</th>
                <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Didaftarkan</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($employee->faceEmbeddings as $embedding)
                <tr class="hover:bg-slate-50">
                    <td class="px-6 py-4 text-sm text-slate-700">{{ $embedding->id }}</td>
                    <td class="px-6 py-4 text-sm text-slate-700">{{ $embedding->model_version }}</td>
                    <td class="px-6 py-4 text-sm text-slate-500">{{ $embedding->quality_score !== null ? number_format($embedding->quality_score, 3) : '-' }}</td>
                    <td>
                        @if ($embedding->is_active)
                            <span class="rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-medium text-emerald-700">Aktif</span>
                        @else
                            <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-600">Nonaktif</span>
                        @endif
                    </td>
                    <td class="px-6 py-4 text-sm text-slate-500">{{ $embedding->created_at?->format('d M Y H:i') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="px-6 py-8 text-center text-sm text-slate-500">Belum ada wajah terdaftar.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
    </div>
@endsection
