<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Invoice {{ $order->order_number }}</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; color: #111827; margin: 0; padding: 32px; font-size: 14px; line-height: 1.5; }
        .container { max-width: 960px; margin: 0 auto; }
        .toolbar { margin-bottom: 24px; }
        .btn { background: #111827; color: #fff; border: 0; border-radius: 6px; padding: 8px 14px; cursor: pointer; }
        .header { display: flex; justify-content: space-between; gap: 24px; border-bottom: 1px solid #e5e7eb; padding-bottom: 20px; margin-bottom: 24px; }
        h1 { margin: 0 0 4px; font-size: 26px; }
        h2 { font-size: 15px; margin: 0 0 8px; text-transform: uppercase; letter-spacing: .04em; color: #4b5563; }
        .muted { color: #6b7280; }
        .grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 24px; margin-bottom: 24px; }
        .box { border: 1px solid #e5e7eb; border-radius: 8px; padding: 16px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 24px; }
        th, td { border-bottom: 1px solid #e5e7eb; padding: 10px 8px; text-align: left; vertical-align: top; }
        th { background: #f9fafb; font-size: 12px; text-transform: uppercase; letter-spacing: .04em; color: #4b5563; }
        .right { text-align: right; }
        .snapshot { color: #6b7280; font-size: 12px; margin-top: 4px; }
        .totals { width: 320px; margin-left: auto; }
        .totals tr td { border: 0; padding: 4px 0; }
        .totals tr.grand td { border-top: 1px solid #111827; padding-top: 10px; font-weight: 700; font-size: 16px; }
        .section { margin-bottom: 24px; }
        @media print {
            body { padding: 0; }
            .toolbar { display: none; }
            .box { break-inside: avoid; }
        }
    </style>
</head>
<body>
<div class="container">
    <div class="toolbar">
        <button type="button" class="btn" onclick="window.print()">Print invoice</button>
    </div>

    <div class="header">
        <div>
            <h1>Invoice</h1>
            <div class="muted">Order {{ $order->order_number }}</div>
            <div class="muted">Placed {{ $order->placed_at?->format('M j, Y H:i') }}</div>
        </div>
        <div class="right">
            <strong>{{ $store['store.name'] ?? config('app.name') }}</strong>
            <div>{{ $store['store.email'] ?? '' }}</div>
            <div>{{ $store['store.phone'] ?? '' }}</div>
            <div>{{ $store['store.address'] ?? '' }}</div>
        </div>
    </div>

    <div class="grid">
        @foreach ($order->addresses as $address)
            <div class="box">
                <h2>{{ ucfirst($address->type->value) }} address</h2>
                <div>{{ $address->first_name }} {{ $address->last_name }}</div>
                @if ($address->company)<div>{{ $address->company }}</div>@endif
                <div>{{ $address->line_1 }}</div>
                @if ($address->line_2)<div>{{ $address->line_2 }}</div>@endif
                <div>{{ $address->city }}@if ($address->state), {{ $address->state }}@endif {{ $address->postal_code }}</div>
                <div>{{ $address->country }}</div>
                @if ($address->phone)<div>{{ $address->phone }}</div>@endif
            </div>
        @endforeach
        <div class="box">
            <h2>Order details</h2>
            <div>Email: {{ $order->email }}</div>
            @if ($order->phone)<div>Phone: {{ $order->phone }}</div>@endif
            <div>Status: {{ $order->status->value }}</div>
            <div>Payment status: {{ $order->payment_status->value }}</div>
            @if ($order->shipping_method_name)<div>Shipping: {{ $order->shipping_method_name }}</div>@endif
            @if ($order->coupon_code)<div>Coupon: {{ $order->coupon_code }}</div>@endif
            @foreach ($order->payments as $payment)
                <div>Payment: {{ $payment->method->value }} — {{ \App\Support\Money::format($payment->amount_cents, $payment->currency) }} ({{ $payment->status->value }})</div>
            @endforeach
        </div>
    </div>

    <table>
        <thead>
        <tr>
            <th>Item</th>
            <th>SKU</th>
            <th class="right">Qty</th>
            <th class="right">Unit price</th>
            <th class="right">Line total</th>
        </tr>
        </thead>
        <tbody>
        @foreach ($order->items as $item)
            <tr>
                <td>
                    <strong>{{ $item->product_name }}</strong>
                    @php($snapshot = $item->product_snapshot ?? [])
                    <div class="snapshot">
                        @foreach (['card_name', 'card_type', 'set_name', 'set_code', 'set_code_printing', 'card_number', 'rarity', 'edition', 'language', 'condition', 'sealed_type', 'card_set_name', 'card_count', 'accessory_type', 'brand', 'model', 'format'] as $field)
                            @if (!empty($snapshot[$field]))
                                <span>{{ ucfirst(str_replace('_', ' ', $field)) }}: {{ $snapshot[$field] }}</span> · 
                            @endif
                        @endforeach
                    </div>
                </td>
                <td>{{ $item->sku }}</td>
                <td class="right">{{ $item->quantity }}</td>
                <td class="right">{{ \App\Support\Money::format($item->unit_price_cents, $order->currency) }}</td>
                <td class="right">{{ \App\Support\Money::format($item->line_total_cents, $order->currency) }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>

    <table class="totals">
        <tr><td>Subtotal</td><td class="right">{{ \App\Support\Money::format($order->subtotal_cents, $order->currency) }}</td></tr>
        @if ($order->discount_total_cents > 0)
            <tr><td>Discount</td><td class="right">−{{ \App\Support\Money::format($order->discount_total_cents, $order->currency) }}</td></tr>
        @endif
        <tr><td>Shipping</td><td class="right">{{ \App\Support\Money::format($order->shipping_total_cents, $order->currency) }}</td></tr>
        <tr>
            <td>
                Tax
                @if (!empty($store['tax.enabled']))
                    <span class="muted">({{ !empty($store['tax.prices_include_tax']) ? 'inclusive' : 'exclusive' }}{{ !empty($store['tax.apply_to_shipping']) ? ', on shipping' : '' }})</span>
                @endif
            </td>
            <td class="right">{{ \App\Support\Money::format($order->tax_total_cents, $order->currency) }}</td>
        </tr>
        <tr class="grand"><td>Total</td><td class="right">{{ \App\Support\Money::format($order->grand_total_cents, $order->currency) }}</td></tr>
    </table>

    @if ($order->customer_note)
        <div class="section">
            <h2>Customer note</h2>
            <p>{{ $order->customer_note }}</p>
        </div>
    @endif
</div>
</body>
</html>
