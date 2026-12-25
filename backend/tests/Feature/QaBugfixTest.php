<?php

namespace Tests\Feature;

use App\Models\DetailPesanan;
use App\Models\Kategori;
use App\Models\Keranjang;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Models\Produk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Regresi untuk bug yang ditemukan di sesi QA 2026-12-25. */
class QaBugfixTest extends TestCase
{
    use RefreshDatabase;

    private function produk(array $attr = []): Produk
    {
        $kategori = Kategori::firstOrCreate(['slug' => 'pola'], ['nama_kategori' => 'Pola']);

        return Produk::create($attr + [
            'kategori_id' => $kategori->id, 'nama_produk' => 'Pola Kemeja', 'slug' => 'pola-kemeja-' . uniqid(),
            'harga' => 50000, 'tipe' => 'fisik', 'stok' => 10, 'status' => 'aktif',
        ]);
    }

    private function pesanan(User $user, Produk $produk, string $status, int $jumlah = 2): Pesanan
    {
        $p = Pesanan::create([
            'user_id' => $user->id, 'no_order' => 'ORD-' . uniqid(), 'tgl_order' => now(),
            'total' => $produk->harga * $jumlah, 'status' => $status, 'tipe_pesanan' => $produk->tipe,
        ]);
        DetailPesanan::create([
            'pesanan_id' => $p->id, 'produk_id' => $produk->id, 'jumlah' => $jumlah,
            'harga' => $produk->harga, 'subtotal' => $produk->harga * $jumlah,
        ]);

        return $p;
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    public function test_tipe_pesanan_ikut_isi_keranjang_bukan_form(): void
    {
        $user = User::factory()->create();
        Keranjang::create(['user_id' => $user->id, 'produk_id' => $this->produk()->id, 'jumlah' => 1]);

        // Form bilang digital, padahal keranjang fisik: dulu lolos tanpa ongkir & alamat
        $this->actingAs($user)->post('/checkout', ['tipe_pesanan' => 'digital', 'metode_pembayaran' => 'cod'])
            ->assertSessionHasErrors(['alamat', 'kurir']);

        $this->assertSame(0, Pesanan::count());
    }

    public function test_checkout_menolak_produk_nonaktif_di_keranjang(): void
    {
        $user = User::factory()->create();
        $produk = $this->produk();
        Keranjang::create(['user_id' => $user->id, 'produk_id' => $produk->id, 'jumlah' => 1]);
        $produk->update(['status' => 'nonaktif']);

        $this->actingAs($user)->post('/checkout', [
            'nama_penerima' => 'Budi', 'no_hp' => '0812', 'alamat' => 'Jl. Melati', 'kota' => 'Bandung', 'kurir' => 'jne', 'metode_pembayaran' => 'cod',
        ])->assertSessionHas('error');

        $this->assertSame(0, Pesanan::count());
        $this->assertSame(10, $produk->fresh()->stok);
    }

    public function test_produk_nonaktif_tidak_bisa_masuk_keranjang(): void
    {
        $user = User::factory()->create();
        $produk = $this->produk(['status' => 'nonaktif']);

        $this->actingAs($user)->post('/keranjang', ['produk_id' => $produk->id, 'jumlah' => 1])
            ->assertSessionHasErrors('produk_id');
        $this->assertSame(0, Keranjang::count());
    }

    public function test_beli_sekarang_menambah_produk_lalu_ke_checkout(): void
    {
        $user = User::factory()->create();
        $produk = $this->produk();

        $this->actingAs($user)->post('/keranjang', ['produk_id' => $produk->id, 'jumlah' => 2, 'langsung' => 1])
            ->assertRedirect(route('checkout'));
        $this->assertSame(2, Keranjang::first()->jumlah);
    }

    public function test_endpoint_payment_lama_sudah_tidak_ada(): void
    {
        $user = User::factory()->create();
        $pesanan = $this->pesanan($user, $this->produk(), 'pending');

        // Dulu: customer bisa ubah pesanan transfer jadi 'diproses' tanpa bayar
        $this->actingAs($user)->post('/payment/cod/' . $pesanan->id)->assertNotFound();
        $this->assertSame('pending', $pesanan->fresh()->status);
    }

    public function test_verifikasi_pembayaran_pesanan_batal_memotong_stok_lagi(): void
    {
        $produk = $this->produk(['stok' => 10]); // stok sudah dikembalikan saat batal
        $pesanan = $this->pesanan(User::factory()->create(), $produk, 'dibatalkan', 3);
        $bayar = Pembayaran::create(['pesanan_id' => $pesanan->id, 'metode' => 'transfer', 'status' => 'gagal']);

        $this->actingAs($this->admin())->put("/admin/pembayaran/{$bayar->id}/verifikasi", ['status' => 'berhasil']);

        $this->assertSame('diproses', $pesanan->fresh()->status);
        $this->assertSame(7, $produk->fresh()->stok);
    }

    public function test_tolak_pembayaran_pesanan_yang_sudah_dikirim_ditolak(): void
    {
        $produk = $this->produk(['stok' => 10]);
        $pesanan = $this->pesanan(User::factory()->create(), $produk, 'dikirim');
        $bayar = Pembayaran::create(['pesanan_id' => $pesanan->id, 'metode' => 'transfer', 'status' => 'berhasil']);

        $this->actingAs($this->admin())->put("/admin/pembayaran/{$bayar->id}/verifikasi", ['status' => 'gagal'])
            ->assertSessionHas('error');

        $this->assertSame('dikirim', $pesanan->fresh()->status);
        $this->assertSame('berhasil', $bayar->fresh()->status);
        $this->assertSame(10, $produk->fresh()->stok);
    }

    public function test_hapus_pesanan_aktif_mengembalikan_stok(): void
    {
        $produk = $this->produk(['stok' => 8]);
        $pesanan = $this->pesanan(User::factory()->create(), $produk, 'diproses', 2);

        $this->actingAs($this->admin())->delete("/admin/pesanan/{$pesanan->id}");

        $this->assertSame(0, Pesanan::count());
        $this->assertSame(10, $produk->fresh()->stok);
    }

    public function test_produk_yang_pernah_dipesan_tidak_bisa_dihapus(): void
    {
        $produk = $this->produk();
        $this->pesanan(User::factory()->create(), $produk, 'selesai');

        $this->actingAs($this->admin())->delete("/admin/produk/{$produk->id}")->assertSessionHasErrors('hapus');

        $this->assertNotNull($produk->fresh());
        $this->assertSame(1, DetailPesanan::count());
    }

    public function test_customer_dengan_pesanan_tidak_bisa_dihapus(): void
    {
        $customer = User::factory()->create();
        $this->pesanan($customer, $this->produk(), 'selesai');

        $this->actingAs($this->admin())->delete("/admin/customer/{$customer->id}")->assertSessionHasErrors('hapus');
        $this->assertSame(1, Pesanan::count());
    }

    public function test_hapus_akun_sendiri_ditolak_kalau_punya_pesanan(): void
    {
        $customer = User::factory()->create();
        $this->pesanan($customer, $this->produk(), 'selesai');

        $this->actingAs($customer)->delete('/profile', ['password' => 'password'])
            ->assertSessionHasErrorsIn('userDeletion', 'password');
        $this->assertNotNull($customer->fresh());
        $this->assertSame(1, Pesanan::count());
    }

    public function test_cari_customer_tidak_menampilkan_admin(): void
    {
        // Admin lain (bukan yang login, karena nama yang login tampil di sidebar)
        User::factory()->create(['role' => 'admin', 'name' => 'Zulkarnain Admin']);
        User::factory()->create(['name' => 'Zulfa Customer']);

        $this->actingAs($this->admin())->get('/admin/customer?search=Zul')
            ->assertOk()->assertSee('Zulfa Customer')->assertDontSee('Zulkarnain Admin');
    }

    public function test_cari_pesanan_tetap_ikut_filter_status(): void
    {
        $user = User::factory()->create(['name' => 'Rina']);
        $produk = $this->produk();
        $selesai = $this->pesanan($user, $produk, 'selesai');
        $pending = $this->pesanan($user, $produk, 'pending');

        $this->actingAs($this->admin())->get('/admin/pesanan?search=Rina&status=selesai')
            ->assertOk()->assertSee($selesai->no_order)->assertDontSee($pending->no_order);
    }

    public function test_kategori_dengan_slug_mirip_ditolak_bukan_error_500(): void
    {
        Kategori::create(['nama_kategori' => 'Kemeja Pria', 'slug' => 'kemeja-pria']);

        $this->actingAs($this->admin())->post('/admin/kategori', ['nama_kategori' => 'Kemeja-Pria'])
            ->assertSessionHasErrors('nama_kategori');
        $this->assertSame(1, Kategori::count());
    }

    public function test_kota_checkout_disimpan_di_alamat(): void
    {
        $user = User::factory()->create();
        Keranjang::create(['user_id' => $user->id, 'produk_id' => $this->produk()->id, 'jumlah' => 1]);

        $this->actingAs($user)->post('/checkout', [
            'nama_penerima' => 'Budi', 'no_hp' => '0812', 'alamat' => 'Jl. Melati 5', 'kurir' => 'jne', 'metode_pembayaran' => 'cod',
        ])->assertSessionHasErrors('kota');

        $this->actingAs($user)->post('/checkout', [
            'nama_penerima' => 'Budi', 'no_hp' => '0812', 'alamat' => 'Jl. Melati 5', 'kota' => 'Garut', 'kurir' => 'jne', 'metode_pembayaran' => 'cod',
        ])->assertRedirect(route('sukses'));
        $this->assertSame('Jl. Melati 5, Garut', Pesanan::first()->alamat);
    }

    public function test_no_hp_saat_register_disimpan(): void
    {
        $this->post('/register', [
            'name' => 'Sari', 'email' => 'sari@contoh.id', 'phone' => '0812-3456-789',
            'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
        ])->assertSessionHasNoErrors();

        $this->assertSame('0812-3456-789', User::where('email', 'sari@contoh.id')->value('no_hp'));
    }

    public function test_kirim_pesanan_fisik_wajib_no_resi(): void
    {
        $pesanan = $this->pesanan(User::factory()->create(), $this->produk(['tipe' => 'fisik']), 'diproses');
        $admin = $this->admin();

        $this->actingAs($admin)->put("/admin/pesanan/{$pesanan->id}/status", ['status' => 'dikirim', 'no_resi' => ''])
            ->assertSessionHasErrors('no_resi');
        $this->assertSame('diproses', $pesanan->fresh()->status);

        $this->actingAs($admin)->put("/admin/pesanan/{$pesanan->id}/status", ['status' => 'dikirim', 'no_resi' => 'SCP123'])
            ->assertSessionHasNoErrors();
        $this->assertSame('dikirim', $pesanan->fresh()->status);
        $this->assertSame('SCP123', $pesanan->fresh()->no_resi);
    }

    public function test_katalog_q_array_tidak_error(): void
    {
        $this->get("/katalog?q[]=x&harga_min[]=1&harga_max[]=2&tipe[]=fisik&sort[]=a")->assertOk();
    }
}
