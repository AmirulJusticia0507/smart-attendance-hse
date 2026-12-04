@extends('layouts.app')

@section('title', 'Pendaftaran Wajah — VisioGuard HR')

@section('content')
    <h1>Pendaftaran Wajah</h1>
    <p class="muted">
        Karyawan: <strong>{{ $employee->full_name }}</strong> ({{ $employee->employee_code }})
    </p>

    <div class="card" style="max-width:560px;">
        <form method="POST" action="{{ route('admin.employees.face.store', $employee) }}" enctype="multipart/form-data">
            @csrf

            <label for="photo">Foto wajah (JPG/PNG, maks. 5 MB)</label>
            <input id="photo" type="file" name="photo" accept="image/jpeg,image/png" required>

            <button type="submit" class="btn">Simpan Wajah</button>
            <a href="{{ route('admin.employees.index') }}" class="btn btn-secondary">Batal</a>
        </form>
    </div>

    <h2 style="margin-top:2rem;">Riwayat Embedding</h2>
    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Model</th>
                <th>Kualitas</th>
                <th>Status</th>
                <th>Didaftarkan</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($employee->faceEmbeddings as $embedding)
                <tr>
                    <td>{{ $embedding->id }}</td>
                    <td>{{ $embedding->model_version }}</td>
                    <td>{{ $embedding->quality_score !== null ? number_format($embedding->quality_score, 3) : '-' }}</td>
                    <td>
                        @if ($embedding->is_active)
                            <span class="badge badge-ok">Aktif</span>
                        @else
                            <span class="badge">Nonaktif</span>
                        @endif
                    </td>
                    <td>{{ $embedding->created_at?->format('d M Y H:i') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="muted">Belum ada wajah terdaftar.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
@endsection
