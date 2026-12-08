<?php

namespace Tests\Feature;

use App\Models\DetailPesanan;
use App\Models\Kategori;
use App\Models\Pesanan;
use App\Models\Produk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    private function pesanan(User $u, string $status, int $total, $tgl, ?Produk $produk = null, int $qty = 1): void
    {
        $p = Pesanan::create([
            'user_id' => $u->id, 'no_order' => 'ORD-' . uniqid(), 'tgl_order' => $tgl,
            'total' => $total, 'status' => $status, 'tipe_pesanan' => $produk?->tipe ?? 'digital',
        ]);
        if ($produk) {
            DetailPesanan::create([
                'pesanan_id' => $p->id, 'produk_id' => $produk->id,
                'jumlah' => $qty, 'harga' => $produk->harga, 'subtotal' => $produk->harga * $qty,
            ]);
        }
    }

    public function test_dashboard_menghitung_data_asli(): void
    {
        $k = Kategori::create(['nama_kategori' => 'Pola', 'slug' => 'pola']);
        $fisik = Produk::create(['kategori_id' => $k->id, 'nama_produk' => 'Pola Kemeja', 'slug' => 'pola-kemeja',
            'harga' => 50000, 'tipe' => 'fisik', 'stok' => 3]);
        $customer = User::factory()->create();

        $this->pesanan($customer, 'diproses', 100000, now(), $fisik, 2);   // terjual hari ini
        $this->pesanan($customer, 'pending', 50000, now());                // masuk, belum terjual
        $this->pesanan($customer, 'dibatalkan', 70000, now());             // masuk, tidak terjual
        $this->pesanan($customer, 'selesai', 30000, now()->subDay());      // terjual kemarin

        $res = $this->actingAs(User::factory()->create(['role' => 'admin']))->get('/admin/dashboard')->assertOk();

        $res->assertViewHas('hari', fn ($h) => $h['pesanan'] === 3 && $h['pendapatan'] === 100000
            && $h['fisik'] === 2 && $h['digital'] === 0 && $h['rata2'] === 100000);
        $res->assertViewHas('chartSales', fn ($s) => count($s) === 7 && $s[6] === 100000 && $s[5] === 30000);
        $res->assertViewHas('terlaris', fn ($t) => $t->first()?->produk_id === $fisik->id && (int) $t->first()->terjual === 2);
        $res->assertSee('Pola Kemeja (3)'); // stok menipis
    }

    public function test_dashboard_kosong_tetap_render(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']))->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('Belum ada pesanan.');
    }
}
