@extends('layouts.app')

@section('title', 'Profil Saya - Pattern Digital Shop')

@section('content')
{{-- Dulu pakai <x-app-layout> Breeze, padahal layouts.app pakai @yield('content'): isi halaman tidak pernah tampil --}}
<section class="min-h-screen py-10" style="background:var(--color-canvas);">
    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
        <nav class="flex items-center gap-2 text-sm mb-3">
            <a href="{{ route('home') }}" class="transition-colors hover:text-ink" style="color:var(--color-muted);">
                <i class="fas fa-home mr-1" style="font-size:11px;"></i>Beranda
            </a>
            <i class="fas fa-chevron-right" style="color:var(--color-line-strong); font-size:9px;"></i>
            <span style="color:var(--color-ink-soft);">Profil</span>
        </nav>
        <h1 class="text-3xl font-bold text-ink font-montserrat tracking-tight mb-8">Profil Saya</h1>

        <div class="space-y-6">
            @foreach(['update-profile-information-form', 'update-password-form', 'delete-user-form'] as $bagian)
            <div class="p-6 sm:p-8 bg-white rounded-xl" style="border:1px solid var(--color-edge);">
                <div class="max-w-xl">
                    @include('profile.partials.' . $bagian)
                </div>
            </div>
            @endforeach
        </div>
    </div>
</section>
@endsection
