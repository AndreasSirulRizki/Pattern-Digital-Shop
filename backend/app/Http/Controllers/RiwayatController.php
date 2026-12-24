<?php

namespace App\Http\Controllers;

use App\Models\Pesanan;
use Illuminate\Support\Facades\Auth;

class RiwayatController extends Controller
{
    private const KURIR  = ['jne' => 'JNE', 'sicepat' => 'SiCepat', 'jt' => 'J&T Express', 'pos' => 'POS Indonesia'];
    private const METODE = ['qris' => 'QRIS', 'transfer' => 'Transfer Bank', 'cod' => 'COD'];
    // Halaman cek resi resmi tiap kurir (belum ada yang nerima resi lewat URL, jadi resi disalin dulu di view)
    private const LACAK  = [
        'jne'     => 'https://www.jne.co.id/tracking-package',
        'sicepat' => 'https://www.sicepat.com/', // /checkAwb sekarang redirect ke beranda
        'jt'      => 'https://jet.co.id/track',
        'pos'     => 'https://www.posindonesia.co.id/id/tracking',
    ];

    public function index()
    {
        $pesanan = Pesanan::with(['detailPesanans.produk', 'pembayaran'])
            ->where('user_id', Auth::id())
            ->latest('tgl_order')
            ->get()
            ->map(fn ($p) => $this->format($p))
            ->all();

        return view('riwayat', compact('pesanan'));
    }

    public function show($id)
    {
        $p        = $this->milikUser($id);
        $pesanan  = $this->detail($p);
        $timeline = $this->timeline($p, $pesanan);

        return view('riwayat-detail', compact('pesanan', 'timeline'));
    }

    public function invoice($id)
    {
        $pesanan = $this->detail($this->milikUser($id));

        return view('invoice', compact('pesanan'));
    }

    /** Scope ke user login: pesanan orang lain → 404. */
    private function milikUser($id): Pesanan
    {
        return Pesanan::with(['detailPesanans.produk', 'pembayaran', 'user'])
            ->where('user_id', Auth::id())
            ->findOrFail($id);
    }

    private function detail(Pesanan $p): array
    {
        return $this->format($p) + [
            'pembeli' => $p->user?->name,
            'email'   => $p->user?->email,
            'alamat'  => [
                'nama'    => $p->nama_penerima,
                'hp'      => $p->no_hp,
                'detail'  => $p->alamat,
                'kodepos' => $p->kode_pos,
            ],
        ];
    }

    /** Ubah model Pesanan ke array yang dipakai view riwayat & riwayat-detail. */
    private function format(Pesanan $p): array
    {
        $bayar = $p->pembayaran;

        return [
            'id'            => $p->id,
            'no_order'      => $p->no_order,
            'tanggal'       => $p->tgl_order->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y · H:i') . ' WIB',
            'status'        => $p->status,
            'tipe'          => $p->tipe_pesanan,
            'kurir'         => self::KURIR[$p->kurir] ?? $p->kurir,
            'no_resi'       => $p->no_resi,
            'lacak_url'     => $p->no_resi ? (self::LACAK[$p->kurir] ?? null) : null,
            'estimasi'      => Pesanan::ESTIMASI[$p->kurir] ?? null,
            'metode'        => self::METODE[$bayar?->metode] ?? '-',
            'status_bayar'  => $bayar?->status,
            'bisa_download' => $bayar?->status === 'berhasil' && $p->status !== 'dibatalkan',
            'items'         => $p->detailPesanans->map(fn ($d) => [
                'nama'   => $d->produk?->nama_produk ?? 'Produk tidak tersedia',
                'slug'   => $d->produk?->slug,
                'tipe'   => $d->produk?->tipe ?? $p->tipe_pesanan,
                'gambar' => $d->produk?->gambar,
                'qty'    => $d->jumlah,
                'harga'  => (int) $d->harga,
            ])->all(),
            'ongkir'        => (int) $p->ongkir,
            'subtotal'      => (int) ($p->total - $p->ongkir),
            'total'         => (int) $p->total,
        ];
    }

    /** Timeline dari status saat ini; DB hanya menyimpan waktu order, jadi langkah lain tanpa jam. */
    private function timeline(Pesanan $p, array $f): array
    {
        $rank  = ['pending' => 0, 'diproses' => 1, 'dikirim' => 2, 'selesai' => 3][$p->status] ?? 0;
        $cod   = $f['metode'] === 'COD';
        // status >= diproses hanya terjadi setelah verifikasi / COD, jadi dianggap lunas
        $lunas = $cod || $f['status_bayar'] === 'berhasil' || $rank >= 1;

        $steps = [['Pesanan Dibuat', "Pesanan #{$p->no_order} berhasil dibuat.", true]];

        if ($p->status === 'dibatalkan') {
            $steps[] = ['Pesanan Dibatalkan', $f['status_bayar'] === 'gagal'
                ? 'Bukti pembayaran ditolak admin.'
                : 'Pesanan dibatalkan.', true];
        } elseif ($p->tipe_pesanan === 'digital') {
            $steps[] = ['Pembayaran Diverifikasi', 'Admin memeriksa bukti pembayaran kamu.', $lunas];
            $steps[] = ['File Siap Didownload', 'File PDF bisa didownload dari halaman ini.', $f['bisa_download']];
        } else {
            $steps[] = $cod
                ? ['Bayar di Tempat (COD)', 'Pembayaran dilakukan saat paket diterima.', true]
                : ['Pembayaran Diverifikasi', 'Admin memeriksa bukti pembayaran kamu.', $lunas];
            $steps[] = ['Pesanan Diproses', 'Tim sedang menyiapkan & mengemas pola kamu.', $rank >= 1];
            $steps[] = ['Pesanan Dikirim', $p->no_resi
                ? "Paket diserahkan ke {$f['kurir']}. Resi: {$p->no_resi}"
                : 'Menunggu pengiriman.', $rank >= 2];
            $steps[] = ['Pesanan Selesai', 'Pesanan sudah diterima.', $rank >= 3];
        }

        // Langkah aktif = langkah pertama yang belum selesai (atau langkah "Dibatalkan")
        $aktif = $p->status === 'dibatalkan'
            ? count($steps) - 1
            : collect($steps)->search(fn ($s) => ! $s[2]);

        return collect($steps)->map(fn ($s, $i) => [
            'time'   => $i === 0 ? $p->tgl_order->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d M · H:i') : '',
            'label'  => $s[0],
            'desc'   => $s[1],
            'done'   => $s[2] && $i !== $aktif,
            'active' => $i === $aktif,
        ])->all();
    }
}
