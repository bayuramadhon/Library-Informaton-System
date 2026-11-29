<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Struk {{ $sale->invoice_no }}</title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: 'DejaVu Sans', Arial, sans-serif;
            font-size: 12px;
            color: #222;
            margin: 0;
            padding: {{ $pdf ? '0' : '24px 12px' }};
            background: {{ $pdf ? '#fff' : '#f1f3f5' }};
        }
        .receipt {
            width: {{ $pdf ? '100%' : '340px' }};
            margin: 0 auto;
            padding: {{ $pdf ? '0' : '18px' }};
            background: #fff;
        }
        .center { text-align: center; }
        .right  { text-align: right; }
        h2 { margin: 0 0 2px; font-size: 16px; }
        .muted { color: #666; }
        hr { border: 0; border-top: 1px dashed #999; margin: 10px 0; }
        table { width: 100%; border-collapse: collapse; }
        td, th { padding: 3px 0; vertical-align: top; }
        th { text-align: left; border-bottom: 1px solid #ccc; font-size: 11px; }
        td.right, th.right { padding-left: 10px; white-space: nowrap; }
        .sum td { padding: 2px 0; }
        .strong { font-weight: bold; }
        .actions { width: 340px; margin: 14px auto 0; text-align: center; }
        .actions a, .actions button {
            display: inline-block; margin: 3px; padding: 8px 14px;
            border: 1px solid #0d6efd; border-radius: 6px; background: #fff;
            color: #0d6efd; font-size: 13px; text-decoration: none; cursor: pointer;
        }
        .actions .primary { background: #0d6efd; color: #fff; }
        @media print {
            body { background: #fff; padding: 0; }
            .receipt { width: 100%; padding: 0; }
            .actions { display: none; }
        }
    </style>
</head>
<body>
    <div class="receipt">
        <div class="center">
            <h2>Rental Buku</h2>
            <div class="muted">Struk Penjualan</div>
        </div>
        <hr>

        <table>
            <tr><td class="muted">No. Invoice</td><td class="right">{{ $sale->invoice_no }}</td></tr>
            <tr><td class="muted">Tanggal</td><td class="right">{{ $sale->localTime()->format('d/m/Y H:i') }}</td></tr>
            <tr><td class="muted">Kasir</td><td class="right">{{ $sale->cashier->username ?? '-' }}</td></tr>
        </table>
        <hr>

        <table>
            <thead>
                <tr>
                    <th>Item</th>
                    <th class="right">Qty</th>
                    <th class="right">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($sale->items as $item)
                    <tr>
                        <td>
                            {{ $item->title }}<br>
                            <span class="muted">@ {{ number_format($item->price, 0, ',', '.') }}</span>
                        </td>
                        <td class="right">{{ $item->qty }}</td>
                        <td class="right">{{ number_format($item->subtotal, 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <hr>

        <table class="sum">
            <tr class="strong"><td>Total</td><td class="right">Rp {{ number_format($sale->total, 0, ',', '.') }}</td></tr>
            <tr><td>Bayar</td><td class="right">Rp {{ number_format($sale->paid, 0, ',', '.') }}</td></tr>
            <tr><td>Kembalian</td><td class="right">Rp {{ number_format($sale->change_amount, 0, ',', '.') }}</td></tr>
        </table>
        <hr>

        <div class="center muted">Terima kasih telah berbelanja!</div>
    </div>

    @unless ($pdf)
        <div class="actions">
            <button type="button" class="primary" onclick="window.print()">Cetak</button>
            <a href="{{ route('pos.receipt', ['sale' => $sale->id, 'download' => 1]) }}">Unduh PDF</a>
            <a href="{{ route('pos.index') }}">Transaksi Baru</a>
            <a href="{{ route('pos.history') }}">Riwayat</a>
        </div>

        @if (request()->boolean('print'))
            <script>
                // Buka dialog cetak otomatis setelah transaksi baru dibuat
                window.addEventListener('load', function () { setTimeout(function () { window.print(); }, 300); });
            </script>
        @endif
    @endunless
</body>
</html>
