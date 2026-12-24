@extends('layouts.admin')

@section('title', 'Laporan & Analitik - Admin')
@section('header-title', 'Laporan & Analitik')

@section('styles')
<style>
    /* ── Stat Cards ── */
    .stat-card {
        background: #ffffff;
        border: 1px solid #e5e7eb;
        border-radius: 12px;
        padding: 20px;
        position: relative;
        overflow: hidden;
        transition: all 0.2s;
    }
    .stat-card::before {
        content: '';
        position: absolute; top: 0; left: 0; right: 0; height: 1px;
        background: linear-gradient(90deg, transparent, rgba(0,0,0,0.04), transparent);
    }
    .stat-card:hover {
        border-color: #d1d5db;
        box-shadow: 0 4px 24px rgba(0,0,0,0.08);
        transform: translateY(-1px);
    }
    .stat-num {
        font-family: 'Montserrat', sans-serif;
        font-weight: 800;
        line-height: 1.1;
    }
    .trend-up {
        display: inline-flex; align-items: center; gap: 3px;
        font-size: 10px; font-weight: 600;
        color: #22c55e;
        background: rgba(34,197,94,0.08);
        border: 1px solid rgba(34,197,94,0.15);
        padding: 2px 7px; border-radius: 10px;
    }
    .trend-down {
        display: inline-flex; align-items: center; gap: 3px;
        font-size: 10px; font-weight: 600;
        color: #ef4444;
        background: rgba(239,68,68,0.08);
        border: 1px solid rgba(239,68,68,0.15);
        padding: 2px 7px; border-radius: 10px;
    }

    /* ── Filter bar ── */
    .filter-select {
        background: #f5f5f5;
        border: 1px solid #e5e7eb;
        border-radius: 8px;
        color: #1a1a1a;
        font-family: 'Inter', sans-serif;
        font-size: 12px;
        padding: 8px 28px 8px 12px;
        outline: none;
        transition: border-color 0.2s;
        cursor: pointer;
        appearance: none;
        -webkit-appearance: none;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='10' height='6'%3E%3Cpath d='M0 0l5 6 5-6z' fill='%236b7280'/%3E%3C/svg%3E");
        background-repeat: no-repeat;
        background-position: right 10px center;
    }
    .filter-select:focus { border-color: #333; color: #1a1a1a; }

    .filter-date-input {
        background: #f5f5f5;
        border: 1px solid #e5e7eb;
        border-radius: 8px;
        color: #1a1a1a;
        font-family: 'Inter', sans-serif;
        font-size: 12px;
        padding: 8px 12px;
        outline: none;
        transition: border-color 0.2s;
        colorscheme: light;
    }
    .filter-date-input:focus { border-color: #333; color: #1a1a1a; }

    /* ── Section card ── */
    .section-card {
        background: #ffffff;
        border: 1px solid #e5e7eb;
        border-radius: 12px;
        overflow: hidden;
    }
    .section-card-header {
        padding: 16px 20px;
        border-bottom: 1px solid #e5e7eb;
        display: flex; align-items: center; justify-content: space-between;
        background: #faf8f5;
    }
    .section-card-body { padding: 20px; }
    .section-card-title {
        font-family: 'Montserrat', sans-serif;
        font-weight: 700;
        font-size: 13px;
        color: #1a1a1a;
    }

    /* ── Table ── */
    .report-table { width: 100%; border-collapse: collapse; font-size: 12px; }
    .report-table thead tr { background: #f5f5f5; border-bottom: 1px solid #e5e7eb; }
    .report-table th {
        padding: 10px 14px;
        text-align: left;
        font-size: 10px; font-weight: 700;
        color: #6b7280; letter-spacing: 0.08em; text-transform: uppercase;
        white-space: nowrap;
    }
    .report-table th:first-child { padding-left: 16px; }
    .report-table th:last-child  { padding-right: 16px; }
    .report-table tbody tr {
        border-bottom: 1px solid #f0f0f0;
        transition: background 0.15s;
    }
    .report-table tbody tr:last-child { border-bottom: none; }
    .report-table tbody tr:hover { background: #f5f5f5; }
    .report-table td {
        padding: 10px 14px;
        color: #1a1a1a;
        vertical-align: middle;
    }
    .report-table td:first-child { padding-left: 16px; }
    .report-table td:last-child  { padding-right: 16px; }

    /* Rank badge */
    .rank-badge {
        display: inline-flex; align-items: center; justify-content: center;
        width: 24px; height: 24px; border-radius: 7px;
        font-family: 'Montserrat', sans-serif;
        font-weight: 700; font-size: 11px;
    }

    /* Progress bar */
    .prog-bar-wrap {
        height: 4px; border-radius: 2px;
        background: #e5e7eb;
        overflow: hidden;
        margin-top: 4px;
    }
    .prog-bar-fill {
        height: 100%; border-radius: 2px;
        transition: width 0.6s ease;
    }

    /* Status badge */
    .badge { display: inline-flex; align-items: center; gap: 4px; padding: 2px 8px; border-radius: 10px; font-size: 10px; font-weight: 600; white-space: nowrap; }
    .badge-selesai  { background: rgba(34,197,94,0.08);  border: 1px solid rgba(34,197,94,0.2);  color: #22c55e; }
    .badge-proses   { background: rgba(234,179,8,0.08);  border: 1px solid rgba(234,179,8,0.2);  color: #eab308; }
    .badge-dikirim  { background: rgba(59,130,246,0.08); border: 1px solid rgba(59,130,246,0.2); color: #3b82f6; }
    .badge-batal    { background: rgba(239,68,68,0.08);  border: 1px solid rgba(239,68,68,0.2);  color: #ef4444; }
    .badge-digital  { background: rgba(51,51,51,0.07);border: 1px solid rgba(51,51,51,0.15);color: #333333;}
    .badge-fisik    { background: rgba(168,85,247,0.08); border: 1px solid rgba(168,85,247,0.2); color: #a855f7; }

    /* Chart container */
    .chart-container { position: relative; }

    /* Donut legend */
    .donut-legend-item {
        display: flex; align-items: center; gap: 8px;
        padding: 6px 0;
        border-bottom: 1px solid #f0f0f0;
        font-size: 12px;
    }
    .donut-legend-item:last-child { border-bottom: none; }
    .donut-legend-dot {
        width: 10px; height: 10px; border-radius: 3px; flex-shrink: 0;
    }

    /* Export PDF = cetak halaman (Simpan sebagai PDF di dialog print browser) */
    .print-only { display: none; }
    @media print {
        @page { size: A4; margin: 12mm; }
        .sidebar, .sidebar-overlay, .admin-topbar, .no-print { display: none !important; }
        .admin-main { margin-left: 0 !important; }
        .admin-content { padding: 0 !important; }
        .print-only { display: block; }
        body { -webkit-print-color-adjust: exact; print-color-adjust: exact; background: #fff !important; }
        canvas { max-width: 100% !important; }
    }
</style>
@endsection

@section('content')
@php
    $rp = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.');
    $palet = ['#c0c0c0', '#3b82f6', '#a855f7', '#22c55e', '#eab308', '#ef4444', '#14b8a6', '#f97316'];
    $totalUnit = max(1, $unit['fisik'] + $unit['digital']);
    $pctFisik = round($unit['fisik'] / $totalUnit * 100);
    $pctDigital = $unit['fisik'] + $unit['digital'] > 0 ? 100 - $pctFisik : 0;
    $maxTerjual = max(1, $topProduk->max('terjual') ?? 1);
    $kartu = [
        ['key' => 'pendapatan', 'label' => 'Total Pendapatan', 'icon' => 'fa-money-bill-wave', 'color' => '#22c55e', 'bg' => 'rgba(34,197,94,0.1)', 'uang' => true],
        ['key' => 'pesanan',    'label' => 'Total Pesanan',    'icon' => 'fa-shopping-bag',    'color' => '#3b82f6', 'bg' => 'rgba(59,130,246,0.1)', 'uang' => false],
        ['key' => 'produk',     'label' => 'Produk Terjual',   'icon' => 'fa-box',             'color' => '#6b7280', 'bg' => 'rgba(192,192,192,0.08)', 'uang' => false],
        ['key' => 'rata2',      'label' => 'Rata-rata Order',  'icon' => 'fa-chart-bar',       'color' => '#eab308', 'bg' => 'rgba(234,179,8,0.1)', 'uang' => true],
    ];
    $statusBadge = [
        'pending'    => ['badge-proses',  'fa-hourglass-half', 'Menunggu Verifikasi'],
        'diproses'   => ['badge-proses',  'fa-clock',          'Diproses'],
        'dikirim'    => ['badge-dikirim', 'fa-truck',          'Dikirim'],
        'selesai'    => ['badge-selesai', 'fa-check',          'Selesai'],
        'dibatalkan' => ['badge-batal',   'fa-times',          'Batal'],
    ];
@endphp

{{-- ════════════════════════════════════════ --}}
{{-- HEADER                                   --}}
{{-- ════════════════════════════════════════ --}}
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
    <div>
        <h1 class="font-montserrat font-bold text-ink text-2xl leading-tight">Laporan &amp; Analitik</h1>
        <p class="text-xs mt-1" style="color:var(--color-muted);">
            <i class="fas fa-chart-line mr-1"></i>
            Penjualan dihitung dari pesanan terverifikasi &amp; COD (status diproses, dikirim, selesai)
        </p>
        <p class="print-only text-xs mt-1" style="color:var(--color-ink);">
            Periode: <strong>{{ $labelPeriode }}</strong> · dicetak {{ now('Asia/Jakarta')->locale('id')->translatedFormat('d M Y H:i') }} WIB
        </p>
    </div>
    <div class="flex items-center gap-2 no-print">
        <button type="button" class="btn-admin-primary" onclick="window.print()">
            <i class="fas fa-file-pdf" style="font-size:10px;"></i>
            Export PDF
        </button>
        <a href="{{ route('admin.laporan.export', request()->query()) }}" class="btn-admin-outline">
            <i class="fas fa-file-csv" style="font-size:10px;"></i>
            Export CSV
        </a>
    </div>
</div>

{{-- ════════════════════════════════════════ --}}
{{-- FILTER PERIODE                           --}}
{{-- ════════════════════════════════════════ --}}
<form method="GET" action="{{ route('admin.laporan') }}" class="no-print"
      x-data="{ showCustom: {{ $periode === 'custom' ? 'true' : 'false' }} }"
      style="background:var(--color-surface-muted);border:1px solid var(--color-line);border-radius:12px;padding:14px 18px;margin-bottom:20px;">
    <div class="flex flex-wrap gap-3 items-end">

        <div>
            <label for="periode" style="display:block;font-size:10px;font-weight:700;color:var(--color-muted);letter-spacing:0.08em;text-transform:uppercase;margin-bottom:5px;">Periode</label>
            <select id="periode" name="periode" class="filter-select" style="min-width:170px;"
                    @change="showCustom = ($event.target.value === 'custom')">
                @foreach(\App\Http\Controllers\Admin\LaporanController::PERIODE as $val => $label)
                <option value="{{ $val }}" @selected($periode === (string) $val)>{{ $label }}</option>
                @endforeach
            </select>
        </div>

        <div x-show="showCustom" x-transition class="flex gap-2 items-end flex-wrap">
            <div>
                <label for="dari" style="display:block;font-size:10px;font-weight:700;color:var(--color-muted);letter-spacing:0.08em;text-transform:uppercase;margin-bottom:5px;">Dari</label>
                <input id="dari" type="date" name="dari" value="{{ request('dari') }}" class="filter-date-input" x-bind:disabled="!showCustom">
            </div>
            <div>
                <label for="sampai" style="display:block;font-size:10px;font-weight:700;color:var(--color-muted);letter-spacing:0.08em;text-transform:uppercase;margin-bottom:5px;">Sampai</label>
                <input id="sampai" type="date" name="sampai" value="{{ request('sampai') }}" class="filter-date-input" x-bind:disabled="!showCustom">
            </div>
        </div>

        <button type="submit" class="btn-admin-outline" style="height:34px;padding:0 16px;white-space:nowrap;">
            <i class="fas fa-filter" style="font-size:10px;"></i>
            Terapkan
        </button>

        @if($errors->any())
        <span style="font-size:11px;color:var(--color-danger);">{{ $errors->first() }}</span>
        @endif

        {{-- Active filter tag --}}
        <div style="margin-left:auto;display:flex;align-items:center;gap:6px;">
            <span style="font-size:11px;color:var(--color-muted);">Menampilkan:</span>
            <span style="font-size:11px;font-weight:600;color:var(--color-ink-soft);background:rgba(51,51,51,0.06);border:1px solid rgba(51,51,51,0.1);padding:3px 10px;border-radius:10px;">
                <i class="fas fa-calendar-alt mr-1" style="font-size:9px;"></i>
                {{ $labelPeriode }}
            </span>
        </div>
    </div>
</form>

{{-- ════════════════════════════════════════ --}}
{{-- STATISTIK UTAMA (4 CARD)                 --}}
{{-- ════════════════════════════════════════ --}}
<div class="grid grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
    @foreach($kartu as $k)
    @php $t = $trend[$k['key']]; @endphp
    <div class="stat-card">
        <div class="flex items-start justify-between mb-4">
            <div style="width:38px;height:38px;border-radius:10px;background:{{ $k['bg'] }};border:1px solid {{ $k['bg'] }};display:flex;align-items:center;justify-content:center;">
                <i class="fas {{ $k['icon'] }}" style="color:{{ $k['color'] }};font-size:14px;"></i>
            </div>
            @if($t !== null)
            <span class="{{ $t >= 0 ? 'trend-up' : 'trend-down' }}">
                <i class="fas {{ $t >= 0 ? 'fa-arrow-up' : 'fa-arrow-down' }}" style="font-size:8px;"></i>{{ $t >= 0 ? '+' : '' }}{{ $t }}%
            </span>
            @endif
        </div>
        <div class="stat-num text-ink" style="font-size:{{ $k['uang'] ? '1.3rem' : '1.6rem' }};">
            {{ $k['uang'] ? $rp($ringkas[$k['key']]) : number_format($ringkas[$k['key']], 0, ',', '.') }}
        </div>
        <div style="font-size:11px;color:#555;margin-top:4px;">{{ $k['label'] }}</div>
        <div style="font-size:10px;color:#333;margin-top:2px;">
            vs {{ $k['uang'] ? $rp($ringkasLalu[$k['key']]) : number_format($ringkasLalu[$k['key']], 0, ',', '.') }} periode sebelumnya
        </div>
    </div>
    @endforeach
</div>

{{-- ════════════════════════════════════════ --}}
{{-- GRAFIK 1 — TREN PENJUALAN (LINE)         --}}
{{-- ════════════════════════════════════════ --}}
<div class="section-card mb-6">
    <div class="section-card-header">
        <div class="flex items-center gap-2">
            <div style="width:28px;height:28px;border-radius:7px;background:rgba(192,192,192,0.06);border:1px solid rgba(192,192,192,0.1);display:flex;align-items:center;justify-content:center;">
                <i class="fas fa-chart-line" style="color:var(--color-muted);font-size:11px;"></i>
            </div>
            <div>
                <div class="section-card-title" style="color:var(--color-ink);">Tren Penjualan</div>
                <div style="font-size:10px;color:var(--color-subtle);margin-top:1px;">{{ $labelPeriode }} · per hari, dalam Rupiah</div>
            </div>
        </div>
    </div>
    <div class="section-card-body">
        <div class="chart-container" style="height:220px;">
            <canvas id="chartTren"></canvas>
        </div>
    </div>
</div>

{{-- ════════════════════════════════════════ --}}
{{-- GRAFIK 2 — KATEGORI + TOP PRODUK (2 kol) --}}
{{-- ════════════════════════════════════════ --}}
<div class="grid grid-cols-1 lg:grid-cols-2 gap-5 mb-6">

    {{-- Donut: Penjualan per Kategori --}}
    <div class="section-card">
        <div class="section-card-header">
            <div class="flex items-center gap-2">
                <div style="width:28px;height:28px;border-radius:7px;background:rgba(192,192,192,0.06);border:1px solid rgba(192,192,192,0.1);display:flex;align-items:center;justify-content:center;">
                    <i class="fas fa-chart-pie" style="color:var(--color-muted);font-size:11px;"></i>
                </div>
                <div class="section-card-title">Penjualan per Kategori</div>
            </div>
        </div>
        <div class="section-card-body">
            @if($kategori->isEmpty())
            <p style="font-size:12px;color:var(--color-muted);">Belum ada penjualan di periode ini.</p>
            @else
            <div class="flex flex-col sm:flex-row gap-6 items-center">
                <div style="width:160px;height:160px;flex-shrink:0;">
                    <canvas id="chartKategori"></canvas>
                </div>
                <div style="flex:1;width:100%;">
                    @foreach($kategori as $i => $k)
                    <div class="donut-legend-item">
                        <div class="donut-legend-dot" style="background:{{ $palet[$i % count($palet)] }};"></div>
                        <span style="flex:1;font-size:12px;color:var(--color-muted);">{{ $k['label'] }}</span>
                        <span style="font-size:12px;font-weight:700;color:var(--color-ink);">{{ $k['pct'] }}%</span>
                    </div>
                    @endforeach
                </div>
            </div>
            @endif
        </div>
    </div>

    {{-- Bar: Top 5 Produk Terlaris --}}
    <div class="section-card">
        <div class="section-card-header">
            <div class="flex items-center gap-2">
                <div style="width:28px;height:28px;border-radius:7px;background:rgba(192,192,192,0.06);border:1px solid rgba(192,192,192,0.1);display:flex;align-items:center;justify-content:center;">
                    <i class="fas fa-trophy" style="color:var(--color-muted);font-size:11px;"></i>
                </div>
                <div class="section-card-title">Top 5 Produk Terlaris</div>
            </div>
        </div>
        <div class="section-card-body">
            @if($topProduk->isEmpty())
            <p style="font-size:12px;color:var(--color-muted);">Belum ada penjualan di periode ini.</p>
            @else
            <div class="chart-container" style="height:190px;">
                <canvas id="chartTopProduk"></canvas>
            </div>
            @endif
        </div>
    </div>

</div>

{{-- ════════════════════════════════════════ --}}
{{-- GRAFIK 3 — FISIK VS DIGITAL              --}}
{{-- ════════════════════════════════════════ --}}
<div class="section-card mb-6">
    <div class="section-card-header">
        <div class="flex items-center gap-2">
            <div style="width:28px;height:28px;border-radius:7px;background:rgba(192,192,192,0.06);border:1px solid rgba(192,192,192,0.1);display:flex;align-items:center;justify-content:center;">
                <i class="fas fa-balance-scale" style="color:var(--color-muted);font-size:11px;"></i>
            </div>
            <div>
                <div class="section-card-title">Perbandingan Fisik vs Digital</div>
                <div style="font-size:10px;color:var(--color-subtle);margin-top:1px;">Unit terjual · ringkasan {{ $labelPeriode }}, grafik 6 bulan terakhir</div>
            </div>
        </div>
        <div class="flex items-center gap-4">
            <span style="display:inline-flex;align-items:center;gap:5px;font-size:11px;color:var(--color-muted);">
                <span style="width:10px;height:10px;border-radius:3px;background:#a855f7;display:inline-block;"></span> Fisik ({{ $pctFisik }}%)
            </span>
            <span style="display:inline-flex;align-items:center;gap:5px;font-size:11px;color:var(--color-muted);">
                <span style="width:10px;height:10px;border-radius:3px;background:#c0c0c0;display:inline-block;"></span> Digital ({{ $pctDigital }}%)
            </span>
        </div>
    </div>
    <div class="section-card-body">
        <div class="grid grid-cols-2 gap-4 mb-5">
            <div style="background:var(--color-surface-muted);border:1px solid var(--color-line);border-radius:10px;padding:14px 16px;">
                <div style="font-size:10px;color:var(--color-muted);font-weight:600;text-transform:uppercase;letter-spacing:0.08em;margin-bottom:6px;">
                    <i class="fas fa-box mr-1" style="color:#a855f7;"></i>Pola Fisik
                </div>
                <div style="font-family:'Montserrat',sans-serif;font-weight:800;font-size:1.4rem;color:#a855f7;">{{ number_format($unit['fisik'], 0, ',', '.') }}</div>
                <div style="font-size:11px;color:var(--color-muted);margin-top:2px;">unit terjual · {{ $pctFisik }}%</div>
                <div class="prog-bar-wrap" style="margin-top:8px;">
                    <div class="prog-bar-fill" style="width:{{ $pctFisik }}%;background:linear-gradient(90deg,#a855f7,#7c3aed);"></div>
                </div>
            </div>
            <div style="background:var(--color-surface-muted);border:1px solid var(--color-line);border-radius:10px;padding:14px 16px;">
                <div style="font-size:10px;color:var(--color-muted);font-weight:600;text-transform:uppercase;letter-spacing:0.08em;margin-bottom:6px;">
                    <i class="fas fa-file-pdf mr-1" style="color:#c0c0c0;"></i>Pola Digital
                </div>
                <div style="font-family:'Montserrat',sans-serif;font-weight:800;font-size:1.4rem;color:#c0c0c0;">{{ number_format($unit['digital'], 0, ',', '.') }}</div>
                <div style="font-size:11px;color:var(--color-muted);margin-top:2px;">unit terjual · {{ $pctDigital }}%</div>
                <div class="prog-bar-wrap" style="margin-top:8px;">
                    <div class="prog-bar-fill" style="width:{{ $pctDigital }}%;background:linear-gradient(90deg,#c0c0c0,#888);"></div>
                </div>
            </div>
        </div>
        <div class="chart-container" style="height:200px;">
            <canvas id="chartFisikDigital"></canvas>
        </div>
    </div>
</div>

{{-- ════════════════════════════════════════ --}}
{{-- TABEL — TOP 10 PRODUK TERLARIS          --}}
{{-- ════════════════════════════════════════ --}}
<div class="section-card mb-6">
    <div class="section-card-header">
        <div class="flex items-center gap-2">
            <div style="width:28px;height:28px;border-radius:7px;background:rgba(192,192,192,0.06);border:1px solid rgba(192,192,192,0.1);display:flex;align-items:center;justify-content:center;">
                <i class="fas fa-medal" style="color:var(--color-muted);font-size:11px;"></i>
            </div>
            <div class="section-card-title">Top 10 Produk Terlaris</div>
        </div>
    </div>
    <div style="overflow-x:auto;">
    <table class="report-table">
        <thead>
            <tr>
                <th style="width:50px;text-align:center;">Rank</th>
                <th>Nama Produk</th>
                <th class="hidden md:table-cell">Kategori</th>
                <th class="hidden sm:table-cell">Tipe</th>
                <th style="text-align:center;">Terjual</th>
                <th style="text-align:right;">Pendapatan</th>
            </tr>
        </thead>
        <tbody>
            @forelse($topProduk as $i => $p)
            @php
                [$rankColor, $rankBg] = match ($i) {
                    0 => ['#eab308', 'rgba(234,179,8,0.1)'],
                    1 => ['#c0c0c0', 'rgba(192,192,192,0.08)'],
                    2 => ['#a855f7', 'rgba(168,85,247,0.08)'],
                    default => ['#555', 'rgba(255,255,255,0.03)'],
                };
            @endphp
            <tr>
                <td style="text-align:center;">
                    <div class="rank-badge" style="background:{{ $rankBg }};color:{{ $rankColor }};margin:0 auto;">{{ $i + 1 }}</div>
                </td>
                <td>
                    <div style="font-size:12px;font-weight:600;color:var(--color-ink);max-width:220px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $p['nama'] }}</div>
                    <div class="prog-bar-wrap" style="max-width:200px;margin-top:5px;">
                        <div class="prog-bar-fill" style="width:{{ round($p['terjual'] / $maxTerjual * 100) }}%;background:linear-gradient(90deg,{{ $rankColor }},{{ $rankColor }}88);"></div>
                    </div>
                </td>
                <td class="hidden md:table-cell">
                    <span style="font-size:11px;color:var(--color-muted);">{{ $p['kat'] }}</span>
                </td>
                <td class="hidden sm:table-cell">
                    @if($p['tipe'] === 'digital')
                    <span class="badge badge-digital">Digital</span>
                    @else
                    <span class="badge badge-fisik">Fisik</span>
                    @endif
                </td>
                <td style="text-align:center;">
                    <span style="font-size:13px;font-weight:700;color:var(--color-ink);">{{ $p['terjual'] }}</span>
                </td>
                <td style="text-align:right;">
                    <span style="font-size:11px;font-weight:600;color:var(--color-muted);">{{ $rp($p['pendapatan']) }}</span>
                </td>
            </tr>
            @empty
            <tr><td colspan="6" style="text-align:center;font-size:12px;color:var(--color-muted);padding:20px;">Belum ada penjualan di periode ini.</td></tr>
            @endforelse
        </tbody>
    </table>
    </div>
</div>

{{-- ════════════════════════════════════════ --}}
{{-- TABEL — PESANAN TERBARU                  --}}
{{-- ════════════════════════════════════════ --}}
<div class="section-card">
    <div class="section-card-header">
        <div class="flex items-center gap-2">
            <div style="width:28px;height:28px;border-radius:7px;background:rgba(192,192,192,0.06);border:1px solid rgba(192,192,192,0.1);display:flex;align-items:center;justify-content:center;">
                <i class="fas fa-receipt" style="color:var(--color-muted);font-size:11px;"></i>
            </div>
            <div class="section-card-title">Pesanan Terbaru</div>
        </div>
        <a href="{{ route('admin.pesanan') }}" class="btn-admin-outline" style="font-size:10px;padding:5px 12px;">
            <i class="fas fa-arrow-right" style="font-size:9px;"></i>
            Lihat Semua
        </a>
    </div>
    <div style="overflow-x:auto;">
    <table class="report-table">
        <thead>
            <tr>
                <th>No. Order</th>
                <th>Customer</th>
                <th class="hidden md:table-cell">Produk</th>
                <th style="text-align:right;">Total</th>
                <th>Status</th>
                <th class="hidden sm:table-cell">Tanggal</th>
            </tr>
        </thead>
        <tbody>
            @forelse($pesananTerbaru as $o)
            @php
                [$cls, $ico, $lbl] = $statusBadge[$o->status] ?? ['badge-batal', 'fa-question', $o->status];
                $produkNama = $o->detailPesanans->first()?->produk?->nama_produk ?? '-';
                $lainnya = $o->detailPesanans->count() - 1;
            @endphp
            <tr>
                <td>
                    <span style="font-size:11px;font-weight:600;color:var(--color-muted);font-family:'Montserrat',sans-serif;">{{ $o->no_order }}</span>
                </td>
                <td>
                    <span style="font-size:12px;color:var(--color-ink);font-weight:500;">{{ $o->user?->name ?? '-' }}</span>
                </td>
                <td class="hidden md:table-cell">
                    <span style="font-size:11px;color:#555;max-width:180px;display:block;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                        {{ $produkNama }}@if($lainnya > 0) +{{ $lainnya }} lainnya @endif
                    </span>
                </td>
                <td style="text-align:right;">
                    <span style="font-size:12px;font-weight:600;color:var(--color-ink);">{{ $rp($o->total) }}</span>
                </td>
                <td>
                    <span class="badge {{ $cls }}"><i class="fas {{ $ico }}" style="font-size:7px;"></i>{{ $lbl }}</span>
                </td>
                <td class="hidden sm:table-cell">
                    <span style="font-size:11px;color:var(--color-muted);">{{ $o->tgl_order->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y') }}</span>
                </td>
            </tr>
            @empty
            <tr><td colspan="6" style="text-align:center;font-size:12px;color:var(--color-muted);padding:20px;">Belum ada pesanan di periode ini.</td></tr>
            @endforelse
        </tbody>
    </table>
    </div>
</div>

@endsection

@section('scripts')
<script>
// ── Shared chart defaults ──
Chart.defaults.color = '#6b7280';
Chart.defaults.borderColor = '#f0f0f0';
Chart.defaults.font.family = "'Inter', sans-serif";
Chart.defaults.font.size = 11;

const tooltipBase = { backgroundColor: '#ffffff', borderColor: '#e5e7eb', borderWidth: 1, padding: 10, titleColor: '#1a1a1a', bodyColor: '#6b7280' };
const PALET = @json($palet);

// ─────────────────────────────────────────
// GRAFIK 1 — Line Chart: Tren Penjualan
// ─────────────────────────────────────────
(function() {
    const ctx = document.getElementById('chartTren').getContext('2d');
    const grad = ctx.createLinearGradient(0, 0, 0, 220);
    grad.addColorStop(0, 'rgba(192,192,192,0.15)');
    grad.addColorStop(1, 'rgba(192,192,192,0)');

    new Chart(ctx, {
        type: 'line',
        data: {
            labels: @json($trenLabels),
            datasets: [{
                label: 'Pendapatan',
                data: @json($trenData),
                borderColor: '#c0c0c0',
                borderWidth: 2,
                backgroundColor: grad,
                fill: true,
                tension: 0.4,
                pointRadius: 0,
                pointHoverRadius: 4,
                pointHoverBackgroundColor: '#c0c0c0',
                pointHoverBorderColor: '#ffffff',
                pointHoverBorderWidth: 2,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: { display: false },
                tooltip: { ...tooltipBase, callbacks: { label: c => ' Rp ' + new Intl.NumberFormat('id-ID').format(c.parsed.y) } }
            },
            scales: {
                x: { grid: { color: '#f0f0f0' }, ticks: { color: '#6b7280', maxTicksLimit: 8, maxRotation: 0 }, border: { color: '#e5e7eb' } },
                y: {
                    beginAtZero: true,
                    grid: { color: '#f0f0f0' },
                    ticks: { color: '#2a2a2a', callback: v => 'Rp ' + (v >= 1000000 ? (v/1000000).toFixed(1)+'Jt' : (v/1000)+'Rb') },
                    border: { color: 'transparent' }
                }
            }
        }
    });
})();

// ─────────────────────────────────────────
// GRAFIK 2a — Donut: Penjualan per Kategori
// ─────────────────────────────────────────
(function() {
    const el = document.getElementById('chartKategori');
    if (!el) return;
    const kategori = @json($kategori);
    new Chart(el.getContext('2d'), {
        type: 'doughnut',
        data: {
            labels: kategori.map(k => k.label),
            datasets: [{
                data: kategori.map(k => k.pct),
                backgroundColor: kategori.map((_, i) => PALET[i % PALET.length]),
                borderColor: '#ffffff',
                borderWidth: 3,
                hoverOffset: 6,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '68%',
            plugins: {
                legend: { display: false },
                tooltip: { ...tooltipBase, callbacks: { label: c => ' ' + c.label + ': ' + c.parsed + '%' } }
            }
        }
    });
})();

// ─────────────────────────────────────────
// GRAFIK 2b — Horizontal Bar: Top 5 Produk
// ─────────────────────────────────────────
(function() {
    const el = document.getElementById('chartTopProduk');
    if (!el) return;
    const top = @json($topProduk->take(5)->values());
    const alpha = [0.7, 0.55, 0.45, 0.35, 0.25];
    new Chart(el.getContext('2d'), {
        type: 'bar',
        data: {
            labels: top.map(p => p.nama.length > 22 ? p.nama.slice(0, 21) + '…' : p.nama),
            datasets: [{
                label: 'Terjual',
                data: top.map(p => p.terjual),
                backgroundColor: top.map((_, i) => `rgba(192,192,192,${alpha[i]})`),
                borderColor: top.map((_, i) => `rgba(192,192,192,${alpha[i] + 0.2})`),
                borderWidth: 1,
                borderRadius: 4,
            }]
        },
        options: {
            indexAxis: 'y',
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: { ...tooltipBase, callbacks: { title: c => top[c[0].dataIndex].nama, label: c => ' ' + c.parsed.x + ' unit terjual' } }
            },
            scales: {
                x: { beginAtZero: true, grid: { color: '#f0f0f0' }, ticks: { color: '#6b7280', precision: 0 }, border: { color: '#e5e7eb' } },
                y: { grid: { display: false }, ticks: { color: '#6b7280' }, border: { color: 'transparent' } }
            }
        }
    });
})();

// ─────────────────────────────────────────
// GRAFIK 3 — Bar: Fisik vs Digital per bulan
// ─────────────────────────────────────────
(function() {
    const bulanan = @json($bulanan);
    new Chart(document.getElementById('chartFisikDigital').getContext('2d'), {
        type: 'bar',
        data: {
            labels: bulanan.map(b => b.label),
            datasets: [
                { label: 'Fisik',   data: bulanan.map(b => b.fisik),   backgroundColor: 'rgba(168,85,247,0.6)', borderColor: 'rgba(168,85,247,0.9)', borderWidth: 1, borderRadius: 4 },
                { label: 'Digital', data: bulanan.map(b => b.digital), backgroundColor: 'rgba(192,192,192,0.35)', borderColor: 'rgba(192,192,192,0.6)', borderWidth: 1, borderRadius: 4 }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: { ...tooltipBase, callbacks: { label: c => ' ' + c.dataset.label + ': ' + c.parsed.y + ' unit' } }
            },
            scales: {
                x: { grid: { color: '#f0f0f0' }, ticks: { color: '#6b7280' }, border: { color: '#e5e7eb' } },
                y: { beginAtZero: true, grid: { color: '#f0f0f0' }, ticks: { color: '#6b7280', precision: 0 }, border: { color: 'transparent' } }
            }
        }
    });
})();
</script>
@endsection
