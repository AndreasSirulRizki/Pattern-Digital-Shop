<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pembayaran;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PembayaranController extends Controller
{
    /**
     * Daftar semua pembayaran — untuk verifikasi admin.
     */
    public function index(Request $request)
    {
        $query = Pembayaran::with(['pesanan.user'])
            ->latest();

        // Filter by status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Filter by metode
        if ($request->filled('metode')) {
            $query->where('metode', $request->metode);
        }

        $pembayaran = $query->paginate(15)->withQueryString();

        // Stats ringkasan
        $stats = [
            'pending'  => Pembayaran::where('status', 'pending')->count(),
            'berhasil' => Pembayaran::where('status', 'berhasil')->count(),
            'gagal'    => Pembayaran::where('status', 'gagal')->count(),
            'total'    => Pembayaran::count(),
        ];

        return view('admin.pembayaran.index', compact('pembayaran', 'stats'));
    }

    /**
     * Verifikasi / batalkan pembayaran.
     */
    public function verifikasi(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:berhasil,gagal',
        ]);

        $pembayaran = Pembayaran::with('pesanan.detailPesanans.produk')->findOrFail($id);
        $pesanan    = $pembayaran->pesanan;

        // Pesanan yang sudah dikirim/selesai tidak boleh dibatalkan lewat tolak pembayaran
        if ($request->status === 'gagal' && in_array($pesanan->status, ['dikirim', 'selesai'])) {
            return back()->with('error', "Pesanan #{$pesanan->no_order} sudah {$pesanan->status}, pembayarannya tidak bisa ditolak.");
        }

        try {
            DB::transaction(function () use ($pembayaran, $pesanan, $request) {
                $pembayaran->update(['status' => $request->status]);

                if ($request->status === 'berhasil') {
                    // Pesanan yang sempat dibatalkan: stoknya sudah dikembalikan, potong lagi
                    if ($pesanan->status === 'dibatalkan') {
                        $pesanan->potongStokLagi();
                    }
                    // Hanya naikkan pending/dibatalkan; dikirim/selesai jangan mundur ke diproses
                    if (in_array($pesanan->status, ['pending', 'dibatalkan'])) {
                        $pesanan->update(['status' => 'diproses']);
                    }
                } else {
                    $pesanan->batalkan(); // + kembalikan stok fisik
                }
            });
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        $label = $request->status === 'berhasil' ? 'diverifikasi ✓' : 'ditolak ✗';

        return back()->with('success', "Pembayaran #{$pembayaran->pesanan->no_order} berhasil {$label}.");
    }
}
