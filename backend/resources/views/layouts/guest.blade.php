<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>Pattern Digital Shop</title>

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@600;700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

        {{-- Dipakai lupa/reset password, verifikasi email, konfirmasi password: tampil seperti halaman toko --}}
        @vite(['resources/css/shop.css', 'resources/js/app.js'])
    </head>
    <body class="antialiased text-ink" style="font-family:'Inter',sans-serif; background:var(--color-canvas);">
        <div class="min-h-screen flex flex-col justify-center items-center px-4 py-10">
            <a href="{{ route('home') }}" class="flex items-center gap-3 mb-6">
                <span class="w-10 h-10 rounded-xl flex items-center justify-center" style="background:var(--color-ink);">
                    <i class="fas fa-scissors text-white" style="font-size:16px;"></i>
                </span>
                <span class="font-montserrat font-bold text-lg text-ink">Pattern Digital Shop</span>
            </a>

            <div class="w-full sm:max-w-md p-6 sm:p-8 bg-white rounded-xl" style="border:1px solid var(--color-edge);">
                {{ $slot }}
            </div>

            <a href="{{ route('login') }}" class="mt-6 text-sm transition-colors hover:text-ink" style="color:var(--color-muted);">
                <i class="fas fa-arrow-left mr-1" style="font-size:11px;"></i>Kembali ke halaman masuk
            </a>
        </div>
    </body>
</html>
