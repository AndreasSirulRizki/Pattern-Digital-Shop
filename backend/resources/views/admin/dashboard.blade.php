@extends('layouts.admin')

@section('title', 'Dashboard Admin')
@section('header-title', 'Dashboard Atelier')

@section('styles')
<style>
    /* ── Dashboard Styles ── */

    /* Stat Card */
    .stat-card {
        background: #ffffff;
        border: 1px solid #e5e7eb;
        border-radius: 12px;
        padding: 20px;
        position: relative;
        overflow: hidden;
        transition: all 0.25s ease;
        box-shadow: 0 1px 3px rgba(0,0,0,0.05);
    }
    .stat-card:hover {
        border-color: #d1d5db;
        box-shadow: 0 8px 24px rgba(0,0,0,0.08);
        transform: translateY(-2px);
    }

    .stat-icon {
        width: 40px; height: 40px;
        border-radius: 10px;
        display: flex; align-items: center; justify-content: center;
        font-size: 16px;
        flex-shrink: 0;
    }

    .stat-value {
        font-family: 'Montserrat', sans-serif;
        font-weight: 800;
        font-size: 2rem;
        line-height: 1;
        color: #1a1a1a;
        margin-top: 12px;
    }
    .stat-label {
        font-size: 12px;
        color: #6b7280;
        margin-top: 5px;
    }

    .stat-trend {
        display: inline-flex; align-items: center; gap: 4px;
        font-size: 11px; font-weight: 600;
        padding: 2px 7px; border-radius: 10px;
        margin-top: 8px;
    }
    .trend-up   { background: rgba(22,163,74,0.1);  border:1px solid rgba(22,163,74,0.2);  color: #16a34a; }
    .trend-down { background: rgba(239,68,68,0.1);  border:1px solid rgba(239,68,68,0.2);  color: #dc2626; }
    .trend-warn { background: rgba(234,179,8,0.1);  border:1px solid rgba(234,179,8,0.2);  color: #d97706; }

    /* Chart card */
    .chart-card {
        background: #ffffff;
        border: 1px solid #e5e7eb;
        border-radius: 12px;
        overflow: hidden;
        box-shadow: 0 1px 3px rgba(0,0,0,0.04);
    }
    .chart-card-header {
        padding: 18px 22px 14px;
        border-bottom: 1px solid #e5e7eb;
        display: flex; align-items: center; justify-content: space-between;
        flex-wrap: wrap; gap: 10px;
        background: #faf8f5;
    }

    /* Chart tab */
    .chart-tab {
        padding: 5px 12px;
        border-radius: 6px;
        font-size: 11px; font-weight: 600;
        cursor: pointer;
        transition: all 0.2s ease;
        border: 1px solid transparent;
        color: #6b7280;
        background: transparent;
        font-family: 'Inter', sans-serif;
    }
    .chart-tab:hover { color: #1a1a1a; }
    .chart-tab.active {
        background: #ffffff;
        border-color: #e5e7eb;
        color: #1a1a1a;
    }

    /* Section header */
    .section-header {
        display: flex; align-items: center; justify-content: space-between;
        margin-bottom: 16px;
        flex-wrap: wrap; gap: 10px;
    }

    /* Table */
    .admin-table { width: 100%; border-collapse: collapse; }
    .admin-table th {
        text-align: left;
        padding: 10px 14px;
        font-size: 10px;
        font-weight: 700;
        color: #6b7280;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        border-bottom: 1px solid #e5e7eb;
        background: #f5f5f5;
        white-space: nowrap;
    }
    .admin-table td {
        padding: 12px 14px;
        font-size: 12px;
        border-bottom: 1px solid #f0f0f0;
        vertical-align: middle;
    }
    .admin-table tr:last-child td { border-bottom: none; }
    .admin-table tr:hover td { background: #faf8f5; }

    /* Status badges */
    .badge {
        display: inline-flex; align-items: center; gap: 4px;
        padding: 3px 9px; border-radius: 12px;
        font-size: 10px; font-weight: 700;
        letter-spacing: 0.04em;
        white-space: nowrap;
    }
    .badge::before { content: ''; width: 5px; height: 5px; border-radius: 50%; flex-shrink: 0; }

    .badge-selesai    { background: rgba(22,163,74,0.1);  border:1px solid rgba(22,163,74,0.25);  color: #15803d; }
    .badge-selesai::before    { background: #16a34a; }
    .badge-diproses   { background: rgba(234,179,8,0.1);  border:1px solid rgba(234,179,8,0.25);  color: #b45309; }
    .badge-diproses::before   { background: #d97706; }
    .badge-dikirim    { background: rgba(59,130,246,0.1); border:1px solid rgba(59,130,246,0.25); color: #1d4ed8; }
    .badge-dikirim::before    { background: #3b82f6; }
    .badge-dibatalkan { background: rgba(239,68,68,0.1);  border:1px solid rgba(239,68,68,0.25);  color: #dc2626; }
    .badge-dibatalkan::before { background: #ef4444; }
    .badge-pending    { background: rgba(168,85,247,0.1); border:1px solid rgba(168,85,247,0.25); color: #7c3aed; }
    .badge-pending::before    { background: #a855f7; }

    .badge-fisik   { background: rgba(168,85,247,0.08); border:1px solid rgba(168,85,247,0.2); color: #7c3aed; font-size:9px; }
    .badge-digital { background: rgba(51,51,51,0.07);   border:1px solid rgba(51,51,51,0.15);  color: #333333; font-size:9px; }
    .badge-combo   { background: rgba(234,179,8,0.08);  border:1px solid rgba(234,179,8,0.2);  color: #d97706; font-size:9px; }

    /* Table action btns */
    .tbl-btn {
        display: inline-flex; align-items: center; gap: 4px;
        padding: 5px 10px;
        border-radius: 6px;
        font-size: 11px; font-weight: 500;
        cursor: pointer;
        transition: all 0.2s;
        text-decoration: none;
        white-space: nowrap;
    }
    .tbl-btn-outline {
        background: #ffffff;
        border: 1px solid #e5e7eb;
        color: #6b7280;
    }
    .tbl-btn-outline:hover { border-color: #1a1a1a; color: #1a1a1a; }

    .tbl-btn-update {
        background: rgba(59,130,246,0.08);
        border: 1px solid rgba(59,130,246,0.2);
        color: #1d4ed8;
    }
    .tbl-btn-update:hover { background: rgba(59,130,246,0.15); }

    /* Metric small */
    .metric-row {
        display: flex; justify-content: space-between; align-items: center;
        padding: 8px 0;
        border-bottom: 1px solid #f0f0f0;
        font-size: 12px;
    }
    .metric-row:last-child { border-bottom: none; }

    /* Page tabs */
    .page-tabs {
        display: flex; gap: 4px;
        padding: 4px;
        background: #f5f5f5;
        border: 1px solid #e5e7eb;
        border-radius: 8px;
    }
    .page-tab {
        padding: 5px 12px;
        border-radius: 5px;
        font-size: 11px; font-weight: 600;
        cursor: pointer;
        transition: all 0.15s;
        color: #6b7280;
        border: 1px solid transparent;
        background: transparent;
        font-family: 'Inter', sans-serif;
    }
    .page-tab.active {
        background: #ffffff;
        border-color: #e5e7eb;
        color: #1a1a1a;
    }
    .page-tab:hover:not(.active) { color: #1a1a1a; }
</style>
@endsection

@section('content')

{{-- ── Welcome Banner ── --}}
<div class="flex items-center justify-between mb-6 flex-wrap gap-3">
    <div>
        <div class="flex items-center gap-2 mb-1">
            <div style="width:6px; height:6px; border-radius:50%; background:var(--color-success);"></div>
            <span class="text-xs" style="color:var(--color-success); font-weight:600; letter-spacing:0.06em;">ONLINE · ATELIER PARTNER</span>
        </div>
        <p class="text-sm" style="color:var(--color-muted);">
            Selamat datang, <strong style="color:var(--color-ink);">{{ Auth::user()->name ?? 'Admin' }}</strong>.
            Hari ini ada <span style="color:var(--color-ink); font-weight:600;">{{ $hari['pesanan'] }}</span> pesanan masuk
            @if($menungguVerif > 0)
                · <a href="{{ route('admin.pembayaran', ['status' => 'pending']) }}" style="color:var(--color-warning); font-weight:600;">{{ $menungguVerif }} pembayaran menunggu verifikasi</a>
            @endif.
        </p>
    </div>
    <div class="flex items-center gap-2">
        <a href="{{ route('admin.pesanan') }}" class="btn-admin-primary gap-2">
            <i class="fas fa-receipt" style="font-size:11px;"></i>
            Kelola Pesanan
        </a>
        <a href="{{ route('admin.produk') }}" class="btn-admin-outline gap-2">
            <i class="fas fa-plus" style="font-size:10px;"></i>
            Produk Baru
        </a>
    </div>
</div>

{{-- ── 4 Stat Cards ── --}}
<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
    @foreach($stats as $s)
    <div class="stat-card">
        <div class="flex items-start justify-between">
            <div class="stat-icon" style="background:{{ $s['bg'] }}; border:1px solid {{ $s['border'] }};">
                <i class="fas {{ $s['icon'] }}" style="color:{{ $s['color'] }};"></i>
            </div>
            <span class="text-xs" style="color:var(--color-subtle); letter-spacing:0.05em; text-transform:uppercase;">
                {{ now()->format('d/m') }}
            </span>
        </div>

        <div class="stat-value">{{ $s['value'] }}
            @if($s['sub'])<span class="text-sm font-normal" style="color:var(--color-muted); margin-left:4px;">{{ $s['sub'] }}</span>@endif
        </div>
        <div class="stat-label">{{ $s['title'] }}</div>

        <div class="flex items-center justify-between mt-2">
            <span class="stat-trend trend-{{ $s['trend_type'] }}">
                <i class="fas {{ $s['trend_type'] === 'up' ? 'fa-arrow-up' : ($s['trend_type'] === 'down' ? 'fa-arrow-down' : 'fa-exclamation') }}" style="font-size:8px;"></i>
                {{ $s['trend'] }}
            </span>
        </div>
        <div class="text-xs mt-1.5 leading-relaxed" style="color:var(--color-muted);">{{ $s['desc'] }}</div>
    </div>
    @endforeach
</div>

{{-- ── Chart + Side Metrics ── --}}
<div class="flex flex-col xl:flex-row gap-4 mb-6">

    {{-- Chart (kiri 70%) --}}
    <div class="chart-card" style="flex:1; min-width:0;">
        <div class="chart-card-header">
            <div>
                <h2 class="font-montserrat font-bold text-ink text-base">Tren Penjualan 7 Hari Terakhir</h2>
                <p class="text-xs mt-0.5" style="color:var(--color-muted);">
                    Pesanan terverifikasi &amp; COD, per hari (WIB)
                </p>
            </div>
            <div class="flex items-center gap-2 flex-wrap">
                <div class="page-tabs" x-data="{ tab: 'nominal' }">
                    <button class="page-tab" :class="tab === 'volume' ? 'active':''" @click="tab='volume'; window.setSalesMode('volume')">Jumlah Pesanan</button>
                    <button class="page-tab" :class="tab === 'nominal' ? 'active':''" @click="tab='nominal'; window.setSalesMode('nominal')">Nominal Rupiah</button>
                </div>
            </div>
        </div>
        <div style="padding:20px;">
            <div style="position:relative; height:260px;">
                <canvas id="salesChart"></canvas>
            </div>
        </div>
    </div>

    {{-- Side Metrics (kanan 30%) --}}
    <div style="width:280px; flex-shrink:0;">
        <div class="chart-card" style="margin-bottom:10px;">
            <div style="padding:16px;">
                <div class="text-xs font-semibold uppercase tracking-widest mb-3" style="color:var(--color-muted);">Ringkasan Hari Ini</div>
                <div class="font-montserrat font-bold" style="font-size:1.6rem; color:var(--color-ink);">Rp {{ number_format($hari['pendapatan'], 0, ',', '.') }}</div>
                <div class="metric-row mt-4">
                    <span style="color:var(--color-muted);">Pesanan Masuk</span>
                    <span class="font-semibold" style="color:var(--color-ink);">{{ $hari['pesanan'] }}</span>
                </div>
                <div class="metric-row">
                    <span style="color:var(--color-muted);">Digital Terjual</span>
                    <span style="color:var(--color-ink-soft); font-weight:600;">{{ $hari['digital'] }} File</span>
                </div>
                <div class="metric-row">
                    <span style="color:var(--color-muted);">Fisik Terjual</span>
                    <span style="color:#7c3aed; font-weight:600;">{{ $hari['fisik'] }} Pola</span>
                </div>
                <div class="metric-row">
                    <span style="color:var(--color-muted);">Rata-rata Order</span>
                    <span style="color:var(--color-muted); font-weight:600;">Rp {{ number_format($hari['rata2'], 0, ',', '.') }}</span>
                </div>
            </div>
        </div>

        <div class="chart-card">
            <div style="padding:16px;">
                <div class="text-xs font-semibold uppercase tracking-widest mb-3" style="color:var(--color-muted);">Pola Terlaris</div>
                @forelse($terlaris as $t)
                <div class="flex items-start gap-3 mb-3 last:mb-0">
                    <div style="width:36px; height:36px; border-radius:8px; background:var(--color-surface-muted); border:1px solid var(--color-line); display:flex; align-items:center; justify-content:center; flex-shrink:0;">
                        <i class="fas {{ $t->produk?->tipe === 'digital' ? 'fa-file-pdf' : 'fa-box' }}" style="color:var(--color-ink-soft); font-size:14px;"></i>
                    </div>
                    <div>
                        <div class="text-sm font-semibold text-ink leading-snug">{{ $t->produk?->nama_produk ?? 'Produk dihapus' }}</div>
                        <div class="text-xs mt-0.5" style="color:var(--color-muted);">{{ $t->terjual }} terjual</div>
                    </div>
                </div>
                @empty
                <p class="text-xs" style="color:var(--color-muted);">Belum ada penjualan.</p>
                @endforelse
            </div>
        </div>
    </div>

</div>

{{-- ── Tabel Pesanan Terbaru ── --}}
<div class="chart-card">
    <div style="padding:16px 20px; border-bottom:1px solid var(--color-line); display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:10px; background:var(--color-canvas);">
        <div class="flex items-center gap-4 flex-wrap">
            <h2 class="font-montserrat font-bold text-ink text-sm">Pesanan Terbaru</h2>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('admin.pesanan') }}" class="btn-admin-primary gap-1.5" style="font-size:11px; padding:6px 12px;">
                <i class="fas fa-list" style="font-size:10px;"></i> Lihat Semua
            </a>
        </div>
    </div>

    <div style="overflow-x:auto;">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>NO. ORDER</th>
                    <th>CUSTOMER</th>
                    <th>TIPE PRODUK</th>
                    <th>METODE &amp; TOTAL</th>
                    <th>STATUS PESANAN</th>
                    <th>AKSI CEPAT</th>
                </tr>
            </thead>
            <tbody>
                @php
                    $statusLabel = ['pending' => 'Menunggu Verifikasi', 'diproses' => 'Diproses', 'dikirim' => 'Dikirim', 'selesai' => 'Selesai', 'dibatalkan' => 'Dibatalkan'];
                    $bayarLabel  = ['pending' => 'Menunggu Verifikasi', 'berhasil' => 'Lunas', 'gagal' => 'Ditolak'];
                @endphp
                @forelse($pesananTerbaru as $p)
                <tr>
                    <td>
                        <div class="font-montserrat font-bold text-ink" style="font-size:11px; letter-spacing:0.04em;">{{ $p->no_order }}</div>
                        <div class="text-xs mt-0.5" style="color:var(--color-muted);">{{ $p->tgl_order->timezone('Asia/Jakarta')->format('d/m H:i') }}</div>
                    </td>
                    <td>
                        <div class="font-semibold text-ink text-xs">{{ $p->user?->name ?? '-' }}</div>
                        <div class="text-xs mt-0.5" style="color:var(--color-muted);">{{ $p->user?->email }}</div>
                    </td>
                    <td>
                        <span class="badge {{ $p->tipe_pesanan === 'digital' ? 'badge-digital' : 'badge-fisik' }}">
                            <i class="fas {{ $p->tipe_pesanan === 'digital' ? 'fa-file-pdf' : 'fa-box' }}" style="font-size:8px; margin-right:3px;"></i>
                            {{ $p->tipe_pesanan === 'digital' ? 'Digital' : 'Fisik' }}
                        </span>
                    </td>
                    <td>
                        <div class="font-montserrat font-bold" style="color:var(--color-ink); font-size:13px;">Rp {{ number_format($p->total, 0, ',', '.') }}</div>
                        <div class="text-xs mt-0.5" style="color:var(--color-muted);">
                            @if($p->pembayaran)
                                {{ strtoupper($p->pembayaran->metode) }} · {{ $p->pembayaran->metode === 'cod' ? 'Bayar di Tempat' : ($bayarLabel[$p->pembayaran->status] ?? $p->pembayaran->status) }}
                            @else
                                -
                            @endif
                        </div>
                    </td>
                    <td>
                        <span class="badge badge-{{ $p->status }}">{{ $statusLabel[$p->status] ?? $p->status }}</span>
                    </td>
                    <td>
                        <div class="flex items-center gap-1.5">
                            @if($p->status === 'pending' && $p->pembayaran)
                            <a href="{{ route('admin.pembayaran', ['status' => 'pending']) }}" class="tbl-btn tbl-btn-update">
                                <i class="fas fa-check" style="font-size:9px;"></i> Verifikasi
                            </a>
                            @endif
                            <a href="{{ route('admin.pesanan', ['search' => $p->no_order]) }}" class="tbl-btn tbl-btn-outline">
                                <i class="fas fa-eye" style="font-size:9px;"></i> Detail
                            </a>
                        </div>
                    </td>
                </tr>
                @empty
                <tr><td colspan="6" class="text-xs text-center" style="color:var(--color-muted); padding:24px;">Belum ada pesanan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@endsection

@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const ctx = document.getElementById('salesChart');
    if (!ctx) return;

    const labels = @json($chartDays);
    const sales  = @json($chartSales);
    const volume = @json($chartVolume);
    let mode = 'nominal';

    const gradient = ctx.getContext('2d').createLinearGradient(0, 0, 0, 260);
    gradient.addColorStop(0,   'rgba(26,26,26,0.12)');
    gradient.addColorStop(0.6, 'rgba(26,26,26,0.04)');
    gradient.addColorStop(1,   'rgba(26,26,26,0)');

    const chart = new Chart(ctx, {
        type: 'line',
        data: {
            labels,
            datasets: [
                {
                    label: 'Total Penjualan',
                    data: sales,
                    borderColor: '#1a1a1a',
                    borderWidth: 2,
                    pointBackgroundColor: '#1a1a1a',
                    pointBorderColor: '#ffffff',
                    pointBorderWidth: 2,
                    pointRadius: 4,
                    pointHoverRadius: 7,
                    fill: true,
                    backgroundColor: gradient,
                    tension: 0.4,
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: '#ffffff',
                    borderColor: '#e5e7eb',
                    borderWidth: 1,
                    titleColor: '#1a1a1a',
                    bodyColor: '#6b7280',
                    padding: 10,
                    callbacks: {
                        label: ctx => {
                            const v = ctx.parsed.y;
                            return mode === 'nominal' ? ' Rp ' + v.toLocaleString('id-ID') : ' ' + v + ' pesanan';
                        }
                    }
                }
            },
            scales: {
                x: {
                    grid: { color: '#f0f0f0', drawBorder: false },
                    ticks: { color: '#6b7280', font: { size: 10, family: 'Inter' } }
                },
                y: {
                    grid: { color: '#f0f0f0', drawBorder: false },
                    ticks: {
                        color: '#6b7280',
                        font: { size: 10, family: 'Inter' },
                        precision: 0,
                        callback: v => mode === 'nominal' ? 'Rp ' + (v/1000000).toFixed(1) + 'jt' : v
                    },
                    beginAtZero: true
                }
            }
        }
    });

    window.setSalesMode = function (m) {
        mode = m;
        chart.data.datasets[0].data = m === 'nominal' ? sales : volume;
        chart.data.datasets[0].label = m === 'nominal' ? 'Total Penjualan' : 'Jumlah Pesanan';
        chart.update();
    };
});
</script>
@endsection
