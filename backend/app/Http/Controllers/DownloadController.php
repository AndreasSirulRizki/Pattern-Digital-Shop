<?php

namespace App\Http\Controllers;

use App\Models\DetailPesanan;
use App\Models\Produk;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class DownloadController extends Controller
{
    /**
     * Download file PDF produk digital.
     * Hanya untuk admin atau customer yang pembayarannya sudah diverifikasi (status 'berhasil').
     */
    public function show(Produk $produk)
    {
        abort_unless($produk->tipe === 'digital' && $produk->file_pdf, 404);

        $user = Auth::user();

        $sudahBeli = $user->role === 'admin' || DetailPesanan::where('produk_id', $produk->id)
            ->whereHas('pesanan', fn ($q) => $q
                ->where('user_id', $user->id)
                ->where('status', '!=', 'dibatalkan')
                ->whereHas('pembayaran', fn ($p) => $p->where('status', 'berhasil')))
            ->exists();

        abort_unless($sudahBeli, 403, 'File hanya bisa didownload setelah pembayaran diverifikasi.');

        abort_unless(Storage::disk('local')->exists($produk->file_pdf), 404, 'File tidak ditemukan.');

        return Storage::disk('local')->download($produk->file_pdf, $produk->slug . '.pdf');
    }
}
