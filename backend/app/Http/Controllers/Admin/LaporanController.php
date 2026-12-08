<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pesanan;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class LaporanController extends Controller
{
    private const TZ = 'Asia/Jakarta';

    public const PERIODE = [
        'hari' => 'Hari Ini', '7' => '7 Hari Terakhir', '30' => '30 Hari Terakhir',
        'bulan' => 'Bulan Ini', 'tahun' => 'Tahun Ini', 'custom' => 'Custom Range',
    ];

    public function index(Request $request)
    {
        [$periode, $mulai, $akhir] = $this->filter($request);

        // Periode pembanding: panjang sama, tepat sebelum periode ini
        $hari       = (int) $mulai->diffInDays($akhir) + 1; // Carbon 3 mengembalikan float
        $mulaiLalu  = $mulai->copy()->subDays($hari);
        $akhirLalu  = $mulai->copy()->subSecond();

        $terjual     = $this->terjual($mulai, $akhir);
        $terjualLalu = $this->terjual($mulaiLalu, $akhirLalu);

        $ringkas     = $this->ringkasan($terjual);
        $ringkasLalu = $this->ringkasan($terjualLalu);
        $trend = collect($ringkas)->map(fn ($v, $k) => $ringkasLalu[$k] > 0
            ? round(($v - $ringkasLalu[$k]) / $ringkasLalu[$k] * 100, 1)
            : null);

        $detail = $terjual->flatMap->detailPesanans;

        // Tren harian (WIB)
        $tren = [];
        for ($d = $mulai->copy(); $d->lte($akhir); $d->addDay()) {
            $tren[$d->toDateString()] = 0;
        }
        foreach ($terjual as $p) {
            $tgl = $p->tgl_order->timezone(self::TZ)->toDateString();
            if (isset($tren[$tgl])) {
                $tren[$tgl] += (int) $p->total;
            }
        }
        $trenLabels = collect(array_keys($tren))
            ->map(fn ($t) => Carbon::parse($t)->locale('id')->translatedFormat('d M'))->all();

        // Penjualan per kategori (nilai subtotal)
        $totalSubtotal = max(1, (int) $detail->sum('subtotal'));
        $kategori = $detail->groupBy(fn ($d) => $d->produk?->kategori?->nama_kategori ?? 'Tanpa Kategori')
            ->map(fn ($g, $nama) => [
                'label' => $nama,
                'nilai' => (int) $g->sum('subtotal'),
                'pct'   => round($g->sum('subtotal') / $totalSubtotal * 100, 1),
            ])->sortByDesc('nilai')->values();

        // Produk terlaris
        $topProduk = $detail->groupBy('produk_id')->map(fn ($g) => [
            'nama'       => $g->first()->produk?->nama_produk ?? 'Produk dihapus',
            'kat'        => $g->first()->produk?->kategori?->nama_kategori ?? '-',
            'tipe'       => $g->first()->produk?->tipe ?? '-',
            'terjual'    => (int) $g->sum('jumlah'),
            'pendapatan' => (int) $g->sum('subtotal'),
        ])->sortByDesc('terjual')->values()->take(10);

        $unit = [
            'fisik'   => (int) $detail->filter(fn ($d) => $d->produk?->tipe === 'fisik')->sum('jumlah'),
            'digital' => (int) $detail->filter(fn ($d) => $d->produk?->tipe === 'digital')->sum('jumlah'),
        ];

        // Fisik vs digital per bulan, 6 bulan terakhir (tidak ikut filter)
        $awal6 = Carbon::now(self::TZ)->startOfMonth()->subMonths(5);
        $bulanan = [];
        for ($m = $awal6->copy(); $m->lte(Carbon::now(self::TZ)); $m->addMonth()) {
            $bulanan[$m->format('Y-m')] = ['label' => $m->locale('id')->translatedFormat('M'), 'fisik' => 0, 'digital' => 0];
        }
        foreach ($this->terjual($awal6, Carbon::now(self::TZ)->endOfDay()) as $p) {
            $key = $p->tgl_order->timezone(self::TZ)->format('Y-m');
            foreach ($p->detailPesanans as $d) {
                if (isset($bulanan[$key]) && in_array($d->produk?->tipe, ['fisik', 'digital'], true)) {
                    $bulanan[$key][$d->produk->tipe] += $d->jumlah;
                }
            }
        }

        $pesananTerbaru = Pesanan::with(['user:id,name', 'detailPesanans.produk:id,nama_produk'])
            ->whereBetween('tgl_order', [$mulai->copy()->utc(), $akhir->copy()->utc()])
            ->latest('tgl_order')->take(5)->get();

        return view('admin.laporan', [
            'periode'        => $periode,
            'labelPeriode'   => $periode === 'custom'
                ? $mulai->locale('id')->translatedFormat('d M Y') . ' – ' . $akhir->locale('id')->translatedFormat('d M Y')
                : self::PERIODE[$periode],
            'ringkas'        => $ringkas,
            'ringkasLalu'    => $ringkasLalu,
            'trend'          => $trend,
            'trenLabels'     => $trenLabels,
            'trenData'       => array_values($tren),
            'kategori'       => $kategori,
            'topProduk'      => $topProduk,
            'unit'           => $unit,
            'bulanan'        => array_values($bulanan),
            'pesananTerbaru' => $pesananTerbaru,
        ]);
    }

    /** CSV satu baris per pesanan terjual, filter periode sama dengan halaman laporan. Jumlah kolom Total = Pendapatan. */
    public function export(Request $request)
    {
        [, $mulai, $akhir] = $this->filter($request);
        $pesanan = $this->terjual($mulai, $akhir)->load(['user:id,name', 'pembayaran'])->sortBy('tgl_order');
        $nama    = 'laporan-penjualan_' . $mulai->format('Y-m-d') . '_' . $akhir->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($pesanan) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM: biar Excel baca UTF-8
            // Pemisah ';' karena Excel dengan format regional Indonesia memakai ';' sebagai pemisah daftar
            fputcsv($out, ['Tanggal (WIB)', 'No. Order', 'Customer', 'Status', 'Tipe', 'Metode Bayar', 'Kurir',
                'Produk', 'Jumlah Item', 'Subtotal', 'Ongkir', 'Total'], ';');
            foreach ($pesanan as $p) {
                fputcsv($out, array_map([$this, 'selAman'], [
                    $p->tgl_order->timezone(self::TZ)->format('Y-m-d H:i'),
                    $p->no_order,
                    $p->user?->name ?? '',
                    $p->status,
                    $p->tipe_pesanan,
                    $p->pembayaran?->metode ?? '',
                    $p->kurir ?? '',
                    $p->detailPesanans->map(fn ($d) => ($d->produk?->nama_produk ?? 'Produk dihapus') . ' x' . $d->jumlah)->join('; '),
                    (int) $p->detailPesanans->sum('jumlah'),
                    (int) ($p->total - $p->ongkir),
                    (int) $p->ongkir,
                    (int) $p->total,
                ]), ';');
            }
            fclose($out);
        }, $nama, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Cegah CSV/formula injection: sel teks yang diawali = + - @ dibuka Excel sebagai rumus. */
    private function selAman($v)
    {
        return is_string($v) && $v !== '' && str_contains("=+-@\t\r", $v[0]) ? "'" . $v : $v;
    }

    /** @return array{0: string, 1: Carbon, 2: Carbon} periode + awal & akhir dalam WIB */
    private function filter(Request $request): array
    {
        $request->validate([
            'periode' => 'nullable|in:' . implode(',', array_keys(self::PERIODE)),
            'dari'    => 'required_if:periode,custom|nullable|date',
            'sampai'  => 'required_if:periode,custom|nullable|date|after_or_equal:dari',
        ]);

        $periode = $request->input('periode', '30');

        return [$periode, ...$this->rentang($periode, $request->dari, $request->sampai)];
    }

    /** @return array{0: Carbon, 1: Carbon} awal & akhir periode dalam WIB */
    private function rentang(string $periode, ?string $dari, ?string $sampai): array
    {
        $now = Carbon::now(self::TZ);

        return match ($periode) {
            'hari'   => [$now->copy()->startOfDay(), $now->copy()->endOfDay()],
            '7'      => [$now->copy()->subDays(6)->startOfDay(), $now->copy()->endOfDay()],
            'bulan'  => [$now->copy()->startOfMonth(), $now->copy()->endOfDay()],
            'tahun'  => [$now->copy()->startOfYear(), $now->copy()->endOfDay()],
            'custom' => [Carbon::parse($dari, self::TZ)->startOfDay(), Carbon::parse($sampai, self::TZ)->endOfDay()],
            default  => [$now->copy()->subDays(29)->startOfDay(), $now->copy()->endOfDay()],
        };
    }

    // shortcut: memuat semua pesanan periode ke memori; ganti ke agregat SQL kalau pesanan per periode > ~10rb
    private function terjual(Carbon $mulai, Carbon $akhir): Collection
    {
        return Pesanan::with('detailPesanans.produk.kategori')
            ->whereBetween('tgl_order', [$mulai->copy()->utc(), $akhir->copy()->utc()])
            ->whereIn('status', DashboardController::STATUS_TERJUAL)
            ->get();
    }

    private function ringkasan(Collection $pesanan): array
    {
        $pendapatan = (int) $pesanan->sum('total');
        $jumlah     = $pesanan->count();

        return [
            'pendapatan' => $pendapatan,
            'pesanan'    => $jumlah,
            'produk'     => (int) $pesanan->flatMap->detailPesanans->sum('jumlah'),
            'rata2'      => $jumlah ? intdiv($pendapatan, $jumlah) : 0,
        ];
    }
}
