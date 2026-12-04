<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/svg+xml" href="{{ asset('icons/icon.svg') }}?v=2">
    <title>Login — VisioGuard</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen items-center justify-center bg-slate-950 px-4 py-12 text-slate-800">
    <div class="w-full max-w-md rounded-3xl border border-cyan-400/20 bg-white p-8 shadow-2xl shadow-cyan-950/40">
        <div class="mb-8">
            <p class="text-xs font-bold uppercase tracking-[0.3em] text-cyan-600">VisioGuard access</p>
            <h1 class="mt-3 text-3xl font-black text-slate-950">Masuk ke workspace</h1>
            <p class="mt-2 text-sm text-slate-500">Akses dashboard sesuai peran akun Anda.</p>
        </div>
        @if ($errors->any())
            <div class="mb-5 rounded-xl bg-rose-50 px-4 py-3 text-sm text-rose-700">{{ $errors->first() }}</div>
        @endif
        <form method="POST" action="{{ route('login.store') }}" class="space-y-5">
            @csrf
            <label class="block text-sm font-semibold text-slate-700">Email
                <input class="mt-2 w-full rounded-xl border-slate-200 bg-slate-50 px-4 py-3 outline-none focus:border-cyan-500 focus:ring-2 focus:ring-cyan-100" type="email" name="email" value="{{ old('email') }}" required autofocus>
            </label>
            <label class="block text-sm font-semibold text-slate-700">Password
                <input class="mt-2 w-full rounded-xl border-slate-200 bg-slate-50 px-4 py-3 outline-none focus:border-cyan-500 focus:ring-2 focus:ring-cyan-100" type="password" name="password" required>
            </label>
            <button class="w-full rounded-xl bg-cyan-600 px-4 py-3 font-bold text-white shadow-lg shadow-cyan-600/20 transition hover:-translate-y-0.5 hover:bg-cyan-500" type="submit">Masuk</button>
        </form>
    </div>
</body>
</html>
