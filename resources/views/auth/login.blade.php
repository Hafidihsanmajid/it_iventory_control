<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Masuk | IT Inventory Control</title>
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-[#183a34] font-sans text-[#17221f]">
        <main class="relative flex min-h-screen items-center justify-center overflow-hidden px-4 py-10">
            <div class="absolute -end-24 -top-24 size-80 rounded-full border border-[#e5d36c]/20 shadow-[0_0_0_32px_rgba(229,211,108,.04),0_0_0_64px_rgba(229,211,108,.04)]"></div>
            <div class="absolute inset-0 opacity-10" style="background-image: linear-gradient(135deg, rgba(255,255,255,.14) 12%, transparent 12%, transparent 50%, rgba(255,255,255,.14) 50%, rgba(255,255,255,.14) 62%, transparent 62%); background-size: 48px 48px;"></div>
            <section class="relative w-full max-w-[430px] rounded-2xl border border-white/15 bg-[#f4f2e9] p-7 shadow-2xl sm:p-10">
                <div class="mb-10 flex items-center justify-center gap-3 font-display font-bold text-[#183a34]"><span class="grid size-11 place-items-center rounded-xl bg-[#e5d36c] text-lg shadow-[4px_4px_0_#183a34]">IT</span><span>Inventory Control</span></div>
                <form method="POST" action="{{ route('login.store') }}" class="space-y-5">
                    @if (session('status') || request()->boolean('timeout'))
                        <div role="alert" class="rounded-lg border border-[#e5d36c] bg-[#fdf9e7] px-4 py-3 text-xs font-medium text-[#6b5610]">
                            {{ session('status') ?? 'Sesi login Anda telah berakhir karena tidak ada aktivitas selama 5 menit. Silakan masuk kembali.' }}
                        </div>
                    @endif
                    @csrf
                    <div><label for="username" class="mb-2 block text-sm font-semibold">Username</label><input id="username" name="username" type="text" value="{{ old('username') }}" placeholder="Masukkan username" autocomplete="username" required autofocus class="block w-full rounded-lg border border-[#d9e4dd] bg-white px-4 py-3 text-sm outline-none transition placeholder:text-[#a0aaa5] focus:border-[#183a34] focus:ring-2 focus:ring-[#183a34]/10">@error('username')<p class="mt-2 text-xs text-[#b34d38]">{{ $message }}</p>@enderror</div>
                    <div><label for="password" class="mb-2 block text-sm font-semibold">Password</label><input id="password" name="password" type="password" placeholder="Masukkan password" autocomplete="current-password" required class="block w-full rounded-lg border border-[#d9e4dd] bg-white px-4 py-3 text-sm outline-none transition placeholder:text-[#a0aaa5] focus:border-[#183a34] focus:ring-2 focus:ring-[#183a34]/10">@error('password')<p class="mt-2 text-xs text-[#b34d38]">{{ $message }}</p>@enderror</div>
                    <button type="submit" class="inline-flex w-full items-center justify-center rounded-lg bg-[#e17043] px-4 py-3.5 text-sm font-bold text-white shadow-lg shadow-[#e17043]/20 transition hover:-translate-y-0.5 hover:bg-[#c85d35]">Masuk ke dashboard</button>
                </form>
                <p class="mt-6 flex items-center justify-center gap-2 text-center text-xs text-[#71827b]"><span class="size-1.5 rounded-full bg-[#67ad79]"></span>Sesi login hanya tersedia untuk administrator.</p>
            </section>
        </main>
    </body>
</html>
