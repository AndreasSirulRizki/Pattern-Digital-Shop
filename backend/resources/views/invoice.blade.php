@php
    $statusBayar = match (true) {
        $pesanan['status'] === 'dibatalkan'       => ['DIBATALKAN', '#dc2626'],
        $pesanan['status_bayar'] === 'berhasil'   => ['LUNAS', '#16a34a'],
        $pesanan['metode'] === 'COD'              => ['BAYAR DI TEMPAT (COD)', '#d97706'],
        $pesanan['status_bayar'] === 'gagal'      => ['PEMBAYARAN DITOLAK', '#dc2626'],
        default                                   => ['MENUNGGU VERIFIKASI', '#d97706'],
    };
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice {{ $pesanan['no_order'] }} - Pattern Digital Shop</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; background: #faf8f5; color: #1a1a1a; font: 14px/1.5 'Inter', system-ui, sans-serif; }
        .page { max-width: 760px; margin: 32px auto; background: #fff; border: 1px solid #e5e7eb; border-radius: 12px; padding: 40px; }
        .row { display: flex; justify-content: space-between; gap: 24px; flex-wrap: wrap; }
        h1 { font: 700 24px/1.2 'Montserrat', system-ui, sans-serif; margin: 0 0 4px; }
        .muted { color: #6b7280; }
        .label { color: #6b7280; font-size: 11px; text-transform: uppercase; letter-spacing: .06em; margin-bottom: 4px; }
        .status { display: inline-block; font-weight: 700; font-size: 12px; padding: 4px 10px; border-radius: 6px; border: 1.5px solid currentColor; }
        table { width: 100%; border-collapse: collapse; margin: 28px 0 8px; }
        th { text-align: left; font-size: 11px; text-transform: uppercase; letter-spacing: .06em; color: #6b7280; border-bottom: 1px solid #e5e7eb; padding: 8px 0; }
        td { padding: 12px 0; border-bottom: 1px solid #f3f4f6; vertical-align: top; }
        .num { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
        .totals { margin-left: auto; width: 280px; }
        .totals div { display: flex; justify-content: space-between; padding: 4px 0; }
        .grand { border-top: 1px solid #e5e7eb; margin-top: 6px; padding-top: 10px !important; font-weight: 700; font-size: 18px; }
        .actions { max-width: 760px; margin: 24px auto 0; display: flex; justify-content: flex-end; gap: 8px; padding: 0 4px; }
        .btn { font: 600 13px system-ui, sans-serif; padding: 10px 18px; border-radius: 8px; border: 1px solid #1a1a1a; background: #1a1a1a; color: #fff; cursor: pointer; text-decoration: none; }
        .btn.outline { background: #fff; color: #1a1a1a; border-color: #d1d5db; }
        @media print {
            body { background: #fff; }
            .actions { display: none; }
            .page { margin: 0; border: 0; padding: 0; max-width: none; }
        }
    </style>
</head>
<body>
    <div class="actions">
        <a href="{{ route('riwayat.detail', $pesanan['id']) }}" class="btn outline">Kembali</a>
        <button type="button" class="btn" onclick="window.print()">Cetak / Simpan PDF</button>
    </div>

    <main class="page">
        <div class="row">
            <div>
                <h1>INVOICE</h1>
                <div class="muted">Pattern Digital Shop · hello@patternshop.id</div>
            </div>
            <div style="text-align:right">
                <div style="font-weight:600">{{ $pesanan['no_order'] }}</div>
                <div class="muted">{{ $pesanan['tanggal'] }}</div>
                <div class="status" style="color:{{ $statusBayar[1] }}; margin-top:8px">{{ $statusBayar[0] }}</div>
            </div>
        </div>

        <div class="row" style="margin-top:32px">
            <div>
                <div class="label">Ditagihkan ke</div>
                <div style="font-weight:600">{{ $pesanan['pembeli'] }}</div>
                <div class="muted">{{ $pesanan['email'] }}</div>
            </div>
            @if($pesanan['tipe'] === 'fisik' && $pesanan['alamat']['detail'])
            <div style="max-width:300px">
                <div class="label">Dikirim ke</div>
                @if($pesanan['alamat']['nama'])
                <div style="font-weight:600">{{ $pesanan['alamat']['nama'] }}@if($pesanan['alamat']['hp']) · {{ $pesanan['alamat']['hp'] }}@endif</div>
                @endif
                <div class="muted">{{ $pesanan['alamat']['detail'] }} {{ $pesanan['alamat']['kodepos'] }}</div>
                <div class="muted">Kurir: {{ $pesanan['kurir'] }}@if($pesanan['no_resi']) · Resi {{ $pesanan['no_resi'] }}@endif</div>
            </div>
            @endif
            <div>
                <div class="label">Metode bayar</div>
                <div style="font-weight:600">{{ $pesanan['metode'] }}</div>
            </div>
        </div>

        <table>
            <thead>
                <tr><th>Produk</th><th class="num">Qty</th><th class="num">Harga</th><th class="num">Subtotal</th></tr>
            </thead>
            <tbody>
                @foreach($pesanan['items'] as $item)
                <tr>
                    <td>{{ $item['nama'] }} <span class="muted">({{ $item['tipe'] === 'digital' ? 'PDF' : 'Fisik' }})</span></td>
                    <td class="num">{{ $item['qty'] }}</td>
                    <td class="num">Rp {{ number_format($item['harga'], 0, ',', '.') }}</td>
                    <td class="num">Rp {{ number_format($item['harga'] * $item['qty'], 0, ',', '.') }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>

        <div class="totals">
            <div><span class="muted">Subtotal</span><span class="num">Rp {{ number_format($pesanan['subtotal'], 0, ',', '.') }}</span></div>
            @if($pesanan['ongkir'] > 0)
            <div><span class="muted">Ongkir {{ $pesanan['kurir'] }}</span><span class="num">Rp {{ number_format($pesanan['ongkir'], 0, ',', '.') }}</span></div>
            @endif
            <div class="grand"><span>Total</span><span class="num">Rp {{ number_format($pesanan['total'], 0, ',', '.') }}</span></div>
        </div>
    </main>
</body>
</html>
