@extends('layouts.app')

@section('title', 'Karyawan — VisioGuard HR')

@section('content')
    <h1>Data Karyawan</h1>
    <p class="muted">Kelola pendaftaran wajah untuk verifikasi absensi biometrik.</p>

    <table>
        <thead>
            <tr>
                <th>Kode</th>
                <th>Nama</th>
                <th>Departemen</th>
                <th>Status</th>
                <th>Wajah</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            @forelse ($employees as $employee)
                <tr>
                    <td>{{ $employee->employee_code }}</td>
                    <td>{{ $employee->full_name }}</td>
                    <td>{{ $employee->department ?? '-' }}</td>
                    <td>{{ $employee->status }}</td>
                    <td>
                        @if ($employee->active_face_embeddings_count > 0)
                            <span class="badge badge-ok">Terdaftar</span>
                        @else
                            <span class="badge badge-missing">Belum terdaftar</span>
                        @endif
                    </td>
                    <td>
                        <a class="btn btn-secondary" href="{{ route('admin.employees.face.create', $employee) }}">
                            Daftarkan Wajah
                        </a>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="muted">Belum ada data karyawan.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div style="margin-top:1rem;">
        {{ $employees->links() }}
    </div>
@endsection
