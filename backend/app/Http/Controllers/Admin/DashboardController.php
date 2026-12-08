<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DetailPesanan;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Models\Produk;
use App\Models\User;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    private const TZ = 'Asia/Jakarta';

    /** Status yang dihitung sebagai penjualan (sudah diverifikasi / COD). */
    public const STATUS_TERJUAL = ['diproses', 'dikirim', 'selesai'];

    public function index()
    {
        $hariIni = Carbon::now(self::TZ)->startOfDay();
        $kemarin = $hariIni->copy()->subDay();

        $hari     = $this->ringkasanHari($hariIni);
        $hariLalu = $this->ringkasanHari($kemarin);

        // Stok menipis: produk fisik aktif dengan stok <= 5
        $stokMenipis = Produk::where('tipe', 'fisik')->where('status', 'aktif')
            ->where('stok', '<=', 5)->orderBy('stok')->get(['nama_produk', 'stok']);

        $pelanggan      = User::where('role', 'customer');
        $totalPelanggan = (clone $pelanggan)->count();
        $pelangganBaru  = (clone $pelanggan)->where('created_at', '>=', $hariIni->copy()->startOfMonth()->utc())->count();
        $menungguVerif  = Pembayaran::where('status', 'pending')->count();

        $stats = [
            [
                'title' => 'Total Pesanan Hari Ini', 'value' => number_format($hari['pesanan'], 0, ',', '.'), 'sub' => 'Pesanan',
                'icon' => 'fa-shopping-bag', 'color' => '#333333', 'bg' => 'rgba(51,51,51,0.07)', 'border' => 'rgba(51,51,51,0.15)',
                'trend' => 'Kemarin: ' . $hariLalu['pesanan'],
                'trend_type' => $hari['pesanan'] >= $hariLalu['pesanan'] ? 'up' : 'down',
                'desc' => "{$hari['digital']} file digital + {$hari['fisik']} pola fisik terjual",
            ],
            [
                'title' => 'Pendapatan Hari Ini', 'value' => $this->rupiah($hari['pendapatan']), 'sub' => '',
                'icon' => 'fa-coins', 'color' => '#16a34a', 'bg' => 'rgba(22,163,74,0.1)', 'border' => 'rgba(22,163,74,0.2)',
                'trend' => 'Kemarin: ' . $this->rupiah($hariLalu['pendapatan']),
                'trend_type' => $hari['pendapatan'] >= $hariLalu['pendapatan'] ? 'up' : 'down',
                'desc' => 'Dari pesanan terverifikasi & COD',
            ],
            [
                'title' => 'Produk Stok Menipis', 'value' => $stokMenipis->count() . ' SKU', 'sub' => '',
                'icon' => 'fa-exclamation-triangle', 'color' => '#d97706', 'bg' => 'rgba(234,179,8,0.1)', 'border' => 'rgba(234,179,8,0.2)',
                'trend' => $stokMenipis->isEmpty() ? 'Stok aman' : 'Perlu Restock',
                'trend_type' => $stokMenipis->isEmpty() ? 'up' : 'warn',
                'desc' => $stokMenipis->isEmpty()
                    ? 'Semua produk fisik stoknya di atas 5'
                    : $stokMenipis->take(3)->map(fn ($p) => "{$p->nama_produk} ({$p->stok})")->join(', '),
            ],
            [
                'title' => 'Total Pelanggan', 'value' => number_format($totalPelanggan, 0, ',', '.'), 'sub' => '',
                'icon' => 'fa-users', 'color' => '#3b82f6', 'bg' => 'rgba(59,130,246,0.1)', 'border' => 'rgba(59,130,246,0.2)',
                'trend' => "+{$pelangganBaru} bulan ini", 'trend_type' => 'up',
                'desc' => 'Customer terdaftar',
            ],
        ];

        // Grafik 7 hari terakhir (termasuk hari ini)
        $chartDays = $chartSales = $chartVolume = [];
        for ($i = 6; $i >= 0; $i--) {
            $tgl = $hariIni->copy()->subDays($i);
            $r   = $i === 0 ? $hari : ($i === 1 ? $hariLalu : $this->ringkasanHari($tgl));
            $chartDays[]   = $tgl->locale('id')->translatedFormat('D d/m');
            $chartSales[]  = $r['pendapatan'];
            $chartVolume[] = $r['terjual'];
        }

        // Produk terlaris sepanjang waktu (pesanan yang tidak dibatalkan)
        $terlaris = DetailPesanan::selectRaw('produk_id, SUM(jumlah) as terjual')
            ->whereHas('pesanan', fn ($q) => $q->where('status', '!=', 'dibatalkan'))
            ->groupBy('produk_id')->orderByDesc('terjual')->with('produk:id,nama_produk,tipe')
            ->take(3)->get();

        $pesananTerbaru = Pesanan::with(['user:id,name,email', 'pembayaran'])->latest('tgl_order')->take(5)->get();

        return view('admin.dashboard', compact(
            'stats', 'hari', 'menungguVerif', 'chartDays', 'chartSales', 'chartVolume', 'terlaris', 'pesananTerbaru'
        ));
    }

    /** Ringkasan satu hari (WIB): jumlah pesanan masuk, pendapatan, item digital/fisik terjual. */
    private function ringkasanHari(Carbon $hari): array
    {
        $range = [$hari->copy()->utc(), $hari->copy()->endOfDay()->utc()];

        $pesanan = Pesanan::whereBetween('tgl_order', $range)->count();
        $terjual = Pesanan::whereBetween('tgl_order', $range)->whereIn('status', self::STATUS_TERJUAL);

        $item = DetailPesanan::whereIn('pesanan_id', (clone $terjual)->select('id'))
            ->join('produk', 'produk.id', '=', 'detail_pesanan.produk_id')
            ->selectRaw('produk.tipe, SUM(detail_pesanan.jumlah) as qty')
            ->groupBy('produk.tipe')->pluck('qty', 'tipe');

        $pendapatan = (int) (clone $terjual)->sum('total');
        $jumlahTerjual = (clone $terjual)->count();

        return [
            'pesanan'    => $pesanan,
            'pendapatan' => $pendapatan,
            'terjual'    => $jumlahTerjual,
            'digital'    => (int) ($item['digital'] ?? 0),
            'fisik'      => (int) ($item['fisik'] ?? 0),
            'rata2'      => $jumlahTerjual ? intdiv($pendapatan, $jumlahTerjual) : 0,
        ];
    }

    private function rupiah(int $n): string
    {
        return 'Rp ' . number_format($n, 0, ',', '.');
    }
}
