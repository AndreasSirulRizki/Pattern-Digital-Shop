<?php

namespace Tests\Feature;

use App\Models\DetailPesanan;
use App\Models\Kategori;
use App\Models\Keranjang;
use App\Models\Pesanan;
use App\Models\Produk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OngkirSlugStokTest extends TestCase
{
    use RefreshDatabase;

    private function produk(array $attr = []): Produk
    {
        $kategori = Kategori::firstOrCreate(['slug' => 'pola'], ['nama_kategori' => 'Pola']);

        return Produk::create($attr + [
            'kategori_id' => $kategori->id, 'nama_produk' => 'Pola Kemeja', 'slug' => 'pola-kemeja',
            'harga' => 50000, 'tipe' => 'fisik', 'stok' => 10,
        ]);
    }

    public function test_ongkir_ikut_kurir_yang_dipilih(): void
    {
        $user = User::factory()->create();
        Keranjang::create(['user_id' => $user->id, 'produk_id' => $this->produk()->id, 'jumlah' => 1]);

        $this->actingAs($user)->post('/checkout', [
            'tipe_pesanan' => 'fisik', 'nama_penerima' => 'Budi', 'no_hp' => '0812',
            'alamat' => 'Jl. Melati 5', 'kota' => 'Bandung', 'kurir' => 'pos', 'metode_pembayaran' => 'cod',
        ])->assertRedirect(route('sukses'));

        $pesanan = Pesanan::first();
        $this->assertSame(Pesanan::ONGKIR['pos'], (int) $pesanan->ongkir);
        $this->assertSame(50000 + Pesanan::ONGKIR['pos'], (int) $pesanan->total);

        $this->actingAs($user)->get('/sukses?order=' . $pesanan->no_order)->assertOk()
            ->assertSee('Est. ' . Pesanan::ESTIMASI['pos']);
    }

    public function test_kurir_tidak_dikenal_ditolak(): void
    {
        $user = User::factory()->create();
        Keranjang::create(['user_id' => $user->id, 'produk_id' => $this->produk()->id, 'jumlah' => 1]);

        $this->actingAs($user)->post('/checkout', [
            'tipe_pesanan' => 'fisik', 'nama_penerima' => 'Budi', 'no_hp' => '0812',
            'alamat' => 'Jl. Melati 5', 'kota' => 'Bandung', 'kurir' => 'gratisan', 'metode_pembayaran' => 'cod',
        ])->assertSessionHasErrors('kurir');

        $this->assertSame(0, Pesanan::count());
    }

    public function test_slug_produk_baru_tidak_bentrok(): void
    {
        $this->produk(['nama_produk' => 'Pola Kemeja', 'slug' => 'pola-kemeja']);
        $this->produk(['nama_produk' => 'Pola Kemeja 3', 'slug' => 'pola-kemeja-3']); // kode lama: count=2 -> 'pola-kemeja-3' = bentrok

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->post('/admin/produk', [
            'kategori_id' => Kategori::first()->id, 'nama_produk' => 'Pola Kemeja!',
            'harga' => 60000, 'tipe' => 'fisik', 'stok' => 5, 'status' => 'aktif',
        ])->assertSessionHasNoErrors();

        $this->assertSame('pola-kemeja-2', Produk::latest('id')->first()->slug);
    }

    public function test_aktifkan_lagi_pesanan_batal_memotong_stok(): void
    {
        $produk = $this->produk(['stok' => 10]); // stok sudah dikembalikan saat dibatalkan
        $pesanan = Pesanan::create([
            'user_id' => User::factory()->create()->id, 'no_order' => 'ORD-1', 'tgl_order' => now(),
            'total' => 100000, 'status' => 'dibatalkan', 'tipe_pesanan' => 'fisik',
        ]);
        DetailPesanan::create([
            'pesanan_id' => $pesanan->id, 'produk_id' => $produk->id,
            'jumlah' => 2, 'harga' => 50000, 'subtotal' => 100000,
        ]);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->put("/admin/pesanan/{$pesanan->id}/status", ['status' => 'diproses'])
            ->assertSessionHasNoErrors();

        $this->assertSame(8, $produk->fresh()->stok);
        $this->assertSame('diproses', $pesanan->fresh()->status);
    }

    public function test_aktifkan_lagi_ditolak_kalau_stok_kurang(): void
    {
        $produk = $this->produk(['stok' => 1]);
        $pesanan = Pesanan::create([
            'user_id' => User::factory()->create()->id, 'no_order' => 'ORD-1', 'tgl_order' => now(),
            'total' => 100000, 'status' => 'dibatalkan', 'tipe_pesanan' => 'fisik',
        ]);
        DetailPesanan::create([
            'pesanan_id' => $pesanan->id, 'produk_id' => $produk->id,
            'jumlah' => 2, 'harga' => 50000, 'subtotal' => 100000,
        ]);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->put("/admin/pesanan/{$pesanan->id}/status", ['status' => 'diproses'])
            ->assertSessionHasErrors('status');

        $this->assertSame(1, $produk->fresh()->stok);
        $this->assertSame('dibatalkan', $pesanan->fresh()->status);
    }
}
