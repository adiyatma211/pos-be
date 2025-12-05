<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body {
            font-family: Courier, monospace;
            font-size: 12px;
            margin: 0;
            padding: 5px;
        }
        .header {
            text-align: center;
            margin-bottom: 10px;
        }
        .store-name {
            font-size: 14px;
            font-weight: bold;
            margin-bottom: 3px;
        }
        .store-info {
            font-size: 10px;
            margin-bottom: 2px;
        }
        .transaction-info {
            margin: 10px 0;
        }
        .transaction-info div {
            margin-bottom: 3px;
        }
        .items-table {
            width: 100%;
            margin: 10px 0;
        }
        .items-table th,
        .items-table td {
            padding: 2px 0;
            font-size: 11px;
        }
        .item-name {
            font-weight: bold;
        }
        .item-qty {
            text-align: center;
        }
        .item-price,
        .item-total {
            text-align: right;
        }
        .summary {
            margin-top: 8px;
        }
        .summary-row {
            margin-bottom: 3px;
        }
        .summary-row.total {
            font-weight: bold;
            margin-top: 5px;
        }
        .footer {
            text-align: center;
            margin-top: 15px;
            font-size: 10px;
        }
        .thank-you {
            font-weight: bold;
            margin-bottom: 3px;
        }
    </style>
</head>
<body>
    <!-- Header -->
    <div class="header">
        <div class="store-name">{{ $storeInfo['name'] }}</div>
        <div class="store-info">{{ $storeInfo['address'] }}</div>
        <div class="store-info">Telp: {{ $storeInfo['phone'] }}</div>
    </div>

    <!-- Transaction Info -->
    <div class="transaction-info">
        <div><strong>No:</strong> {{ $transaction->code }}</div>
        <div><strong>Tanggal:</strong> {{ $date }}</div>
        <div><strong>Kasir:</strong> Admin</div>
    </div>

    <!-- Items -->
    <div class="items-table">
        <div><strong>Produk</strong> <strong style="float: right;">Qty</strong> <strong style="float: right; margin-right: 50px;">Harga</strong> <strong style="float: right; margin-right: 100px;">Total</strong></div>
        @foreach($transaction->items as $item)
        <div>
            <span class="item-name">{{ Str::limit($item->product_name, 30) }}</span>
            <span class="item-qty" style="float: right;">{{ number_format($item->qty) }}</span>
            <span class="item-price" style="float: right; margin-right: 50px;">{{ number_format($item->price, 0, ',', '.') }}</span>
            <span class="item-total" style="float: right; margin-right: 100px;">{{ number_format($item->price * $item->qty, 0, ',', '.') }}</span>
        </div>
        @endforeach
    </div>

    <!-- Summary -->
    <div class="summary">
        <div>Subtotal ({{ $totalItems }} items): <span style="float: right;">{{ number_format($transaction->subtotal, 0, ',', '.') }}</span></div>
        <div>Tunai: <span style="float: right;">{{ number_format($transaction->paid, 0, ',', '.') }}</span></div>
        <div>Kembali: <span style="float: right;">{{ number_format($transaction->change, 0, ',', '.') }}</span></div>
        <div style="font-weight: bold; margin-top: 5px;">TOTAL: <span style="float: right;">{{ number_format($transaction->total, 0, ',', '.') }}</span></div>
    </div>

    <!-- Footer -->
    <div class="footer">
        <div class="thank-you">~ TERIMA KASIH ~</div>
        <div class="payment-methods">Cash, QRIS, Transfer Bank</div>
        <div style="font-size: 9px; margin-top: 10px;">
            Barang yang sudah dibeli<br>
            tidak dapat dikembalikan
        </div>
    </div>
</body>
</html>