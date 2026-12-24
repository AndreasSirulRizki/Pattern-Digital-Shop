<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Pesanan extends Model
{
    protected $table = 'pesanan';

    // Tarif flat per kurir (Rp). shortcut: belum per berat/kota, ganti ke API ongkir (RajaOngkir dll) kalau kirim ke luar Jawa makin banyak
    public const ONGKIR = ['jne' => 24000, 'sicepat' => 28000, 'jt' => 22000, 'pos' => 19000];
    // Estimasi tiba, sama dengan yang tampil di pilihan kurir checkout
    public const ESTIMASI = ['jne' => '2–3 hari', 'sicepat' => '1–2 hari', 'jt' => '2–3 hari', 'pos' => '2–4 hari'];

    protected $fillable = [
        'user_id',
        'no_order',
        'tgl_order',
        'total',
        'status',
        'tipe_pesanan',
        'nama_penerima',
        'no_hp',
        'alamat',
        'kode_pos',
        'kurir',
        'ongkir',
        'no_resi',
    ];

    protected $casts = [
        'tgl_order' => 'datetime',
        'total'     => 'decimal:0',
        'ongkir'    => 'decimal:0',
    ];

    /**
     * Pesanan dimiliki oleh satu user.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Pesanan memiliki banyak detail pesanan.
     */
    public function detailPesanans(): HasMany
    {
        return $this->hasMany(DetailPesanan::class, 'pesanan_id');
    }

    /**
     * Pesanan memiliki satu pembayaran.
     */
    public function pembayaran(): HasOne
    {
        return $this->hasOne(Pembayaran::class, 'pesanan_id');
    }

    /**
     * Batalkan pesanan + kembalikan stok produk fisik (sekali saja).
     * Panggil di dalam DB::transaction.
     */
    public function batalkan(): void
    {
        if ($this->status === 'dibatalkan') {
            return;
        }

        foreach ($this->detailPesanans as $detail) {
            if ($detail->produk && $detail->produk->tipe === 'fisik') {
                $detail->produk->increment('stok', $detail->jumlah);
            }
        }

        $this->update(['status' => 'dibatalkan']);
    }

    /**
     * Kebalikan batalkan(): potong lagi stok produk fisik sebelum pesanan dibatalkan diaktifkan lagi.
     * Panggil di dalam DB::transaction. Lempar exception kalau stok sudah tidak cukup.
     */
    public function potongStokLagi(): void
    {
        foreach ($this->detailPesanans as $detail) {
            $produk = Produk::lockForUpdate()->find($detail->produk_id);
            if (! $produk || $produk->tipe !== 'fisik') {
                continue;
            }
            if ($produk->stok < $detail->jumlah) {
                throw new \RuntimeException("Stok '{$produk->nama_produk}' tinggal {$produk->stok} pcs, pesanan tidak bisa diaktifkan lagi.");
            }
            $produk->decrement('stok', $detail->jumlah);
        }
    }
}
