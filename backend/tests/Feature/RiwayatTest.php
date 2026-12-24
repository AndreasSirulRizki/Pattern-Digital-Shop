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

class RiwayatTest extends TestCase
{
    use RefreshDatabase;

    private function pesanan(User $user, string $statusBayar, array $attr = []): Pesanan
    {
        $kategori = Kategori::firstOrCreate(['slug' => 'pola'], ['nama_kategori' => 'Pola']);
        $produk = Produk::create([
            'kategori_id' => $kategori->id, 'nama_produk' => 'Pola ' . uniqid(), 'slug' => 'pola-' . uniqid(),
            'harga' => 10000, 'tipe' => 'digital', 'file_pdf' => 'pdf/x.pdf',
        ]);
        $pesanan = Pesanan::create(array_merge([
            'user_id' => $user->id, 'no_order' => 'ORD-' . uniqid(), 'tgl_order' => now(),
            'total' => 10000, 'status' => 'pending', 'tipe_pesanan' => 'digital',
        ], $attr));
        DetailPesanan::create([
            'pesanan_id' => $pesanan->id, 'produk_id' => $produk->id,
            'jumlah' => 1, 'harga' => 10000, 'subtotal' => 10000,
        ]);
        Pembayaran::create(['pesanan_id' => $pesanan->id, 'metode' => 'qris', 'status' => $statusBayar]);

        return $pesanan->load('detailPesanans.produk');
    }

    public function test_riwayat_hanya_menampilkan_pesanan_milik_sendiri(): void
    {
        $user = User::factory()->create();
        $punyaku = $this->pesanan($user, 'pending');
        $punyaOrang = $this->pesanan(User::factory()->create(), 'pending');

        $this->actingAs($user)->get('/riwayat')
            ->assertOk()
            ->assertSee($punyaku->no_order)
            ->assertDontSee($punyaOrang->no_order)
            ->assertSee('Menunggu Verifikasi');
    }

    public function test_riwayat_kosong(): void
    {
        $this->actingAs(User::factory()->create())->get('/riwayat')
            ->assertOk()
            ->assertSee('Belum ada pesanan');
    }

    public function test_link_download_hanya_muncul_setelah_pembayaran_berhasil(): void
    {
        $user = User::factory()->create();
        $pending = $this->pesanan($user, 'pending');
        $lunas = $this->pesanan($user, 'berhasil', ['status' => 'diproses']);

        $res = $this->actingAs($user)->get('/riwayat')->assertOk();
        $res->assertSee(route('download', $lunas->detailPesanans[0]->produk->slug));
        $res->assertDontSee(route('download', $pending->detailPesanans[0]->produk->slug));

        $this->get('/riwayat/' . $lunas->id)->assertOk()
            ->assertSee('Lunas')
            ->assertSee(route('download', $lunas->detailPesanans[0]->produk->slug));
    }

    public function test_detail_pesanan_orang_lain_404(): void
    {
        $orang = $this->pesanan(User::factory()->create(), 'berhasil');

        $this->actingAs(User::factory()->create())->get('/riwayat/' . $orang->id)->assertNotFound();
    }

    public function test_detail_fisik_menampilkan_data_penerima(): void
    {
        $user = User::factory()->create();
        $p = $this->pesanan($user, 'pending', [
            'tipe_pesanan' => 'fisik', 'nama_penerima' => 'Siti Aminah', 'no_hp' => '0811111111',
            'alamat' => 'Jl. Melati 5', 'kode_pos' => '40111', 'kurir' => 'jne', 'ongkir' => 15000,
        ]);

        $this->actingAs($user)->get('/riwayat/' . $p->id)->assertOk()
            ->assertSee('Siti Aminah')
            ->assertSee('Jl. Melati 5')
            ->assertSee('JNE')
            ->assertSee(\App\Models\Pesanan::ESTIMASI['jne']);
    }

    public function test_invoice_hanya_untuk_pemilik(): void
    {
        $user = User::factory()->create();
        $p = $this->pesanan($user, 'berhasil');

        $this->actingAs($user)->get('/riwayat/' . $p->id . '/invoice')->assertOk()
            ->assertSee($p->no_order)
            ->assertSee('LUNAS');

        $this->actingAs(User::factory()->create())->get('/riwayat/' . $p->id . '/invoice')->assertNotFound();
    }

    public function test_tombol_lacak_muncul_setelah_ada_resi(): void
    {
        $user = User::factory()->create();
        $attr = ['tipe_pesanan' => 'fisik', 'status' => 'dikirim', 'kurir' => 'jne', 'alamat' => 'Jl. Melati 5'];
        $belum = $this->pesanan($user, 'berhasil', $attr);
        $sudah = $this->pesanan($user, 'berhasil', $attr + ['no_resi' => 'JNE123']);

        $this->actingAs($user)->get('/riwayat/' . $belum->id)->assertDontSee('jne.co.id/tracking');
        $this->actingAs($user)->get('/riwayat/' . $sudah->id)->assertSee('jne.co.id/tracking')->assertSee('JNE123');
    }
}
