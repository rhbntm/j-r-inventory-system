<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice - {{ $order->order_id }}</title>
    <style>
        body {
            font-family: 'Helvetica', 'Arial', sans-serif;
            color: #333;
            line-height: 1.6;
            margin: 0;
            padding: 20px;
        }
        .invoice-box {
            max-width: 800px;
            margin: auto;
            padding: 30px;
            border: 1px solid #eee;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.15);
        }
        .header {
            display: flex;
            justify-content: space-between;
            margin-bottom: 20px;
            border-bottom: 2px solid #3498db;
            padding-bottom: 10px;
        }
        .header h1 {
            color: #3498db;
            margin: 0;
            font-size: 28px;
        }
        .info-section {
            display: flex;
            justify-content: space-between;
            margin-bottom: 30px;
        }
        .info-col {
            flex-basis: 45%;
        }
        .info-col h3 {
            margin-top: 0;
            color: #2c3e50;
            font-size: 16px;
            text-transform: uppercase;
        }
        .info-col p {
            margin: 5px 0;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        table thead th {
            background-color: #f8f9fa;
            border-bottom: 2px solid #dee2e6;
            text-align: left;
            padding: 10px;
            font-weight: bold;
        }
        table tbody td {
            padding: 10px;
            border-bottom: 1px solid #eee;
        }
        .totals {
            text-align: right;
            margin-top: 20px;
        }
        .totals p {
            margin: 5px 0;
            font-size: 16px;
        }
        .totals .grand-total {
            font-size: 20px;
            font-weight: bold;
            color: #3498db;
            border-top: 2px solid #3498db;
            display: inline-block;
            padding-top: 10px;
            margin-top: 10px;
        }
        .footer {
            margin-top: 50px;
            text-align: center;
            font-size: 12px;
            color: #777;
            border-top: 1px solid #eee;
            padding-top: 20px;
        }
        .badge {
            padding: 3px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: bold;
            text-transform: uppercase;
        }
        .badge-shopee { background-color: #ee4d2d; color: white; }
        .badge-lazada { background-color: #00008b; color: white; }
        .badge-tiktok { background-color: #000000; color: white; }
        .badge-facebook { background-color: #1877f2; color: white; }
        .badge-instagram { background-color: #e1306c; color: white; }
        .badge-other { background-color: #6c757d; color: white; }
    </style>
</head>
<body>
    <div class="invoice-box">
        <div class="header">
            <div>
                <h1>INVOICE</h1>
                <p>#{{ $order->order_id }}</p>
            </div>
            <div style="text-align: right;">
                <p><strong>Date:</strong> {{ $order->order_date->format('M d, Y') }}</p>
            </div>
        </div>

        <div class="info-section">
            <div class="info-col">
                <h3>Customer Details</h3>
                <p><strong>Buyer Name:</strong> {{ $order->buyer_name }}</p>
            </div>
            <div class="info-col" style="text-align: right;">
                <h3>Status</h3>
                <p>{{ ucfirst($order->status) }}</p>
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th>Product</th>
                    <th style="text-align: center;">Qty</th>
                    <th style="text-align: right;">Unit Price</th>
                    <th style="text-align: right;">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                @foreach($order->items as $item)
                    <tr>
                        <td>
                            <strong>{{ $item->product->name }}</strong><br>
                            <small>SKU: {{ $item->product->sku }}</small>
                        </td>
                        <td style="text-align: center;">{{ $item->quantity }}</td>
                        <td style="text-align: right;">&#8369;{{ number_format($item->selling_price, 2) }}</td>
                        <td style="text-align: right;">&#8369;{{ number_format($item->subtotal, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="totals">
            <div class="grand-total">
                Total Amount: &#8369;{{ number_format($order->total_amount, 2) }}
            </div>
        </div>

        @if($order->notes)
            <div style="margin-top: 30px;">
                <h3>Notes:</h3>
                <p>{{ $order->notes }}</p>
            </div>
        @endif

        <div class="footer">
            <p>Thank you for your business!</p>
            <p>Generated on {{ now()->format('M d, Y H:i:s') }}</p>
        </div>
    </div>
</body>
</html>
