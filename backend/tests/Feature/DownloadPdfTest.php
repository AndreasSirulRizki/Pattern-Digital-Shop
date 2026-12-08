<?php

namespace Tests\Feature;

use App\Models\DetailPesanan;
use App\Models\Kategori;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Models\Produk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DownloadPdfTest extends TestCase
{
    use RefreshDatabase;

    private Produk $produk;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::disk('local')->put('pdf/pola.pdf', '%PDF-1.4 test');

        $kategori = Kategori::create(['nama_kategori' => 'Pola', 'slug' => 'pola']);
        $this->produk = Produk::create([
            'kategori_id' => $kategori->id,
            'nama_produk' => 'Pola Digital',
            'slug'        => 'pola-digital',
            'harga'       => 10000,
            'tipe'        => 'digital',
            'file_pdf'    => 'pdf/pola.pdf',
        ]);
    }

    private function beli(User $user, string $statusBayar, string $statusPesanan = 'diproses'): void
    {
        $pesanan = Pesanan::create([
            'user_id' => $user->id, 'no_order' => 'ORD-' . uniqid(), 'tgl_order' => now(),
            'total' => 10000, 'status' => $statusPesanan, 'tipe_pesanan' => 'digital',
        ]);
        DetailPesanan::create([
            'pesanan_id' => $pesanan->id, 'produk_id' => $this->produk->id,
            'jumlah' => 1, 'harga' => 10000, 'subtotal' => 10000,
        ]);
        Pembayaran::create(['pesanan_id' => $pesanan->id, 'metode' => 'transfer', 'status' => $statusBayar]);
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get('/download/pola-digital')->assertRedirect('/login');
    }

    public function test_belum_beli_ditolak(): void
    {
        $this->actingAs(User::factory()->create())->get('/download/pola-digital')->assertForbidden();
    }

    public function test_pembayaran_pending_ditolak(): void
    {
        $user = User::factory()->create();
        $this->beli($user, 'pending', 'pending');
        $this->actingAs($user)->get('/download/pola-digital')->assertForbidden();
    }

    public function test_pembeli_lain_tidak_bisa_pakai_pembelian_orang(): void
    {
        $this->beli(User::factory()->create(), 'berhasil');
        $this->actingAs(User::factory()->create())->get('/download/pola-digital')->assertForbidden();
    }

    public function test_pembayaran_berhasil_bisa_download(): void
    {
        $user = User::factory()->create();
        $this->beli($user, 'berhasil');
        $this->actingAs($user)->get('/download/pola-digital')
            ->assertOk()
            ->assertDownload('pola-digital.pdf');
    }

    public function test_admin_bisa_download(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get('/download/pola-digital')->assertOk();
    }
}
