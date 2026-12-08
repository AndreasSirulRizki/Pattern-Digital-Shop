<?php

namespace Tests\Feature;

use App\Models\DetailPesanan;
use App\Models\Kategori;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Models\Produk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AkunDanVerifikasiTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_nonaktif_tidak_bisa_login(): void
    {
        $user = User::factory()->create(['status' => 'nonaktif']);

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_sesi_customer_yang_dinonaktifkan_langsung_logout(): void
    {
        $user = User::factory()->create(['status' => 'aktif']);
        $this->actingAs($user)->get('/keranjang')->assertOk();

        $user->update(['status' => 'nonaktif']);

        $this->actingAs($user->fresh())->get('/keranjang')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_tolak_pembayaran_mengembalikan_stok_sekali(): void
    {
        $kategori = Kategori::create(['nama_kategori' => 'Pola', 'slug' => 'pola']);
        $produk = Produk::create([
            'kategori_id' => $kategori->id, 'nama_produk' => 'Pola Kemeja', 'slug' => 'pola-kemeja',
            'harga' => 50000, 'tipe' => 'fisik', 'stok' => 8, // sudah dikurangi 2 saat checkout
        ]);
        $pesanan = Pesanan::create([
            'user_id' => User::factory()->create()->id, 'no_order' => 'ORD-1', 'tgl_order' => now(),
            'total' => 100000, 'status' => 'pending', 'tipe_pesanan' => 'fisik',
        ]);
        DetailPesanan::create([
            'pesanan_id' => $pesanan->id, 'produk_id' => $produk->id,
            'jumlah' => 2, 'harga' => 50000, 'subtotal' => 100000,
        ]);
        $bayar = Pembayaran::create(['pesanan_id' => $pesanan->id, 'metode' => 'qris', 'status' => 'pending']);

        $admin = User::factory()->create(['role' => 'admin']);
        $url = "/admin/pembayaran/{$bayar->id}/verifikasi";

        $this->actingAs($admin)->put($url, ['status' => 'gagal'])->assertRedirect();
        $this->actingAs($admin)->put($url, ['status' => 'gagal']); // klik dua kali

        $this->assertSame(10, $produk->fresh()->stok);
        $this->assertSame('dibatalkan', $pesanan->fresh()->status);
        $this->assertSame('gagal', $bayar->fresh()->status);
    }
}
