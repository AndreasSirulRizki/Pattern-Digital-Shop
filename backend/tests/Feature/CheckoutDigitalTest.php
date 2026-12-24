<?php

namespace Tests\Feature;

use App\Models\Kategori;
use App\Models\Keranjang;
use App\Models\Pesanan;
use App\Models\Produk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CheckoutDigitalTest extends TestCase
{
    use RefreshDatabase;

    private function keranjangDigital(User $user): void
    {
        $kategori = Kategori::create(['nama_kategori' => 'Pola', 'slug' => 'pola']);
        $produk = Produk::create([
            'kategori_id' => $kategori->id, 'nama_produk' => 'Pola Gaun', 'slug' => 'pola-gaun',
            'harga' => 25000, 'tipe' => 'digital', 'file_pdf' => 'pdf/gaun.pdf',
        ]);
        Keranjang::create(['user_id' => $user->id, 'produk_id' => $produk->id, 'jumlah' => 1]);
    }

    public function test_halaman_checkout_digital_tanpa_klaim_palsu(): void
    {
        $user = User::factory()->create();
        $this->keranjangDigital($user);

        $this->actingAs($user)->get('/checkout')->assertOk()
            ->assertSee('Pembayaran Produk Digital')
            ->assertDontSee('Midtrans')
            ->assertDontSee('dikirim ke email');
    }

    public function test_checkout_digital_sampai_halaman_sukses(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $this->keranjangDigital($user);

        $this->actingAs($user)->post('/checkout', [
            'tipe_pesanan' => 'digital', 'metode_pembayaran' => 'qris',
            'bukti' => UploadedFile::fake()->image('bukti.jpg'),
        ])->assertRedirect(route('sukses'));

        $pesanan = Pesanan::first();
        $this->assertSame(25000, (int) $pesanan->total);
        $this->assertSame('pending', $pesanan->pembayaran->status);
        Storage::disk('public')->assertExists($pesanan->pembayaran->bukti);

        // flash session hilang setelah 1 request, jadi buka lagi pakai ?order=
        $this->actingAs($user)->get('/sukses?order=' . $pesanan->no_order)->assertOk()
            ->assertSee($pesanan->no_order)
            ->assertSee('Riwayat Pesanan')
            ->assertDontSee('garmentpro.com');
    }

    public function test_sukses_tanpa_pesanan_valid_balik_ke_riwayat(): void
    {
        $this->actingAs(User::factory()->create())->get('/sukses')->assertRedirect(route('riwayat'));
        $this->actingAs(User::factory()->create())->get('/sukses?order=ORD-PUNYA-ORANG')->assertRedirect(route('riwayat'));
    }
}
