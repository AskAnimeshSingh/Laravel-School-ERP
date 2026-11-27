<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Login — {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[radial-gradient(circle_at_top_left,#dcece4,transparent_40%),radial-gradient(circle_at_bottom_right,#d7e3f2,transparent_35%),#f3f6f4]">
<div class="mx-auto flex min-h-screen max-w-6xl items-center px-4 py-10">
    <div class="grid w-full overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-xl md:grid-cols-2">
        <div class="relative hidden bg-[linear-gradient(145deg,#0b3d2e,#1e4d7b)] p-10 text-white md:block">
            <div class="absolute inset-0 opacity-30" style="background-image:radial-gradient(circle at 20% 20%,#fff3,transparent 40%),radial-gradient(circle at 80% 60%,#fff2,transparent 35%)"></div>
            <div class="relative">
                <p class="text-sm uppercase tracking-[0.2em] text-emerald-100">School ERP</p>
                <h1 class="mt-4 font-[family-name:var(--font-display)] text-4xl leading-tight">Maharani Avantibai Poorv Madhyamik Vidyalaya</h1>
                <p class="mt-4 max-w-md text-emerald-50/90">Ramnagar, Chitrakoot — Nursery to Class 8. Fast dashboards, role permissions, Indian fee workflows.</p>
            </div>
        </div>
        <div class="p-8 md:p-10">
            <h2 class="font-[family-name:var(--font-display)] text-2xl text-slate-900">Sign in</h2>
            <p class="mt-1 text-sm text-slate-500">Use your school ERP account</p>

            <form method="POST" action="{{ route('login') }}" class="mt-8 space-y-4">
                @csrf
                <div>
                    <label class="mb-1 block text-sm font-medium">Email</label>
                    <input type="email" name="email" value="{{ old('email', 'management1@school.test') }}" class="erp-input" required autofocus>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium">Password</label>
                    <input type="password" name="password" value="password" class="erp-input" required>
                </div>
                <label class="flex items-center gap-2 text-sm text-slate-600">
                    <input type="checkbox" name="remember" value="1"> Remember me
                </label>
                @error('email')
                    <p class="text-sm text-rose-600">{{ $message }}</p>
                @enderror
                <button class="erp-btn-primary w-full">Login</button>
            </form>

            <p class="mt-6 text-xs text-slate-500">Demo: management1@school.test / password</p>
        </div>
    </div>
</div>
</body>
</html>
