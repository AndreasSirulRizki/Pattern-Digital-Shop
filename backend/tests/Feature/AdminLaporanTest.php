<?php

namespace Tests\Feature;

use App\Models\DetailPesanan;
use App\Models\Kategori;
use App\Models\Pesanan;
use App\Models\Produk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminLaporanTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Produk $fisik;
    private Produk $digital;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['role' => 'admin']);
        $kemeja = Kategori::create(['nama_kategori' => 'Kemeja', 'slug' => 'kemeja']);
        $gaun = Kategori::create(['nama_kategori' => 'Gaun', 'slug' => 'gaun']);
        $this->fisik = Produk::create(['kategori_id' => $kemeja->id, 'nama_produk' => 'Pola Kemeja', 'slug' => 'pola-kemeja', 'harga' => 50000, 'tipe' => 'fisik', 'stok' => 10]);
        $this->digital = Produk::create(['kategori_id' => $gaun->id, 'nama_produk' => 'Pola Gaun', 'slug' => 'pola-gaun', 'harga' => 25000, 'tipe' => 'digital']);
    }

    private function pesanan(string $status, $tgl, Produk $produk, int $qty): void
    {
        $p = Pesanan::create([
            'user_id' => $this->admin->id, 'no_order' => 'ORD-' . uniqid(), 'tgl_order' => $tgl,
            'total' => $produk->harga * $qty, 'status' => $status, 'tipe_pesanan' => $produk->tipe,
        ]);
        DetailPesanan::create([
            'pesanan_id' => $p->id, 'produk_id' => $produk->id,
            'jumlah' => $qty, 'harga' => $produk->harga, 'subtotal' => $produk->harga * $qty,
        ]);
    }

    public function test_laporan_30_hari_dan_pembanding(): void
    {
        $this->pesanan('selesai', now()->subDays(2), $this->fisik, 3);    // 150.000
        $this->pesanan('diproses', now(), $this->digital, 2);             // 50.000
        $this->pesanan('pending', now(), $this->fisik, 5);                // bukan penjualan
        $this->pesanan('dibatalkan', now(), $this->fisik, 5);             // bukan penjualan
        $this->pesanan('selesai', now()->subDays(40), $this->fisik, 2);   // periode sebelumnya: 100.000

        $res = $this->actingAs($this->admin)->get('/admin/laporan')->assertOk();

        $res->assertViewHas('ringkas', ['pendapatan' => 200000, 'pesanan' => 2, 'produk' => 5, 'rata2' => 100000]);
        $res->assertViewHas('ringkasLalu', fn ($r) => $r['pendapatan'] === 100000);
        $res->assertViewHas('trend', fn ($t) => $t['pendapatan'] === 100.0);
        $res->assertViewHas('trenData', fn ($d) => count($d) === 30 && array_sum($d) === 200000);
        $res->assertViewHas('unit', ['fisik' => 3, 'digital' => 2]);
        $res->assertViewHas('kategori', fn ($k) => $k[0]['label'] === 'Kemeja' && $k[0]['pct'] === 75.0);
        $res->assertViewHas('topProduk', fn ($t) => $t[0]['nama'] === 'Pola Kemeja' && $t[0]['terjual'] === 3);
    }

    public function test_filter_hari_ini_dan_custom(): void
    {
        $this->pesanan('selesai', now()->subDays(2), $this->fisik, 3);
        $this->pesanan('diproses', now(), $this->digital, 2);

        $this->actingAs($this->admin)->get('/admin/laporan?periode=hari')->assertOk()
            ->assertViewHas('ringkas', fn ($r) => $r['pendapatan'] === 50000);

        $dari = now('Asia/Jakarta')->subDays(3)->toDateString();
        $sampai = now('Asia/Jakarta')->subDay()->toDateString();
        $this->get("/admin/laporan?periode=custom&dari={$dari}&sampai={$sampai}")->assertOk()
            ->assertViewHas('ringkas', fn ($r) => $r['pendapatan'] === 150000)
            ->assertViewHas('trenData', fn ($d) => count($d) === 3);
    }

    public function test_filter_tidak_valid_ditolak(): void
    {
        $this->actingAs($this->admin)->get('/admin/laporan?periode=custom&dari=2026-11-10&sampai=2026-11-01')
            ->assertSessionHasErrors('sampai');
    }

    public function test_laporan_kosong_tetap_render(): void
    {
        $this->actingAs($this->admin)->get('/admin/laporan')->assertOk()
            ->assertSee('Belum ada penjualan di periode ini.');
    }

    public function test_export_csv_sesuai_filter_dan_aman_dari_formula(): void
    {
        $this->admin->update(['name' => '=HYPERLINK("http://jahat")']);
        $this->pesanan('selesai', now()->subDays(2), $this->fisik, 3);   // 150.000, masuk
        $this->pesanan('pending', now(), $this->fisik, 5);               // bukan penjualan
        $this->pesanan('selesai', now()->subDays(40), $this->fisik, 2);  // di luar 30 hari

        $res = $this->actingAs($this->admin)->get('/admin/laporan/export?periode=30')->assertOk();
        $this->assertStringContainsString('text/csv', $res->headers->get('Content-Type'));
        $this->assertStringContainsString('attachment', $res->headers->get('Content-Disposition'));

        $csv = $res->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $baris = array_map(fn ($l) => str_getcsv($l, ';'), array_filter(explode("\n", substr($csv, 3))));
        $this->assertCount(2, $baris); // header + 1 pesanan
        $this->assertSame('Total', end($baris[0]));
        $this->assertSame('150000', end($baris[1]));
        $this->assertSame('Pola Kemeja x3', $baris[1][7]);
        $this->assertSame("'=HYPERLINK(\"http://jahat\")", $baris[1][2]);
    }

    public function test_export_csv_hanya_admin(): void
    {
        $this->actingAs(User::factory()->create())->get('/admin/laporan/export')->assertStatus(403);
    }
}
