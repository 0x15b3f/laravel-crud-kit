<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'الصفحة') — {{ config('crud-kit.ui.app_name', 'لوحة التحكم') }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    @if (file_exists(public_path('build/manifest.json')))
        @vite(['resources/css/app.css'])
    @else
        <script src="https://cdn.tailwindcss.com"></script>
    @endif

    <style>
        body { font-family: 'Cairo', ui-sans-serif, system-ui, -apple-system, 'Segoe UI', sans-serif; }
    </style>
</head>
<body class="min-h-screen bg-slate-100 text-slate-800 antialiased">
    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-6 py-4">
            <a href="{{ url('/') }}" class="flex items-center gap-3 text-lg font-extrabold text-slate-900">
                <span class="grid h-10 w-10 place-items-center rounded-xl bg-indigo-600 text-sm font-black text-white">CK</span>
                {{ config('crud-kit.ui.app_name', 'لوحة التحكم') }}
            </a>
            <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-bold text-slate-500">CRUD Kit</span>
        </div>
    </header>

    <main class="mx-auto max-w-6xl px-6 py-8">
        @if (session('status'))
            <div class="mb-6 flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-bold text-emerald-700">
                <span class="grid h-5 w-5 place-items-center rounded-full bg-emerald-600 text-[11px] text-white">✓</span>
                {{ session('status') }}
            </div>
        @endif

        @yield('content')
    </main>

    <footer class="mx-auto max-w-6xl px-6 pb-10 text-center text-xs text-slate-400">
        الصفحات دي مولّدة بـ <span class="font-bold text-slate-500">CRUD Kit</span> — عدّلها براحتك.
    </footer>
</body>
</html>
