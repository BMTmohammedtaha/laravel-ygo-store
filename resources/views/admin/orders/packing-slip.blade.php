<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Packing slip {{ $order->order_number }}</title>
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
        .box { border: 1px solid #e5e7eb; border-radius: 8px; padding: 16px; margin-bottom: 24px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 24px; }
        th, td { border-bottom: 1px solid #e5e7eb; padding: 10px 8px; text-align: left; vertical-align: top; }
        th { background: #f9fafb; font-size: 12px; text-transform: uppercase; letter-spacing: .04em; color: #4b5563; }
        .right { text-align: right; }
        .snapshot { color: #6b7280; font-size: 12px; margin-top: 4px; }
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
        <button type="button" class="btn" onclick="window.print()">Print packing slip</button>
    </div>

    <div class="header">
        <div>
            <h1>Packing slip</h1>
            <div class="muted">Order {{ $order->order_number }}</div>
            <div class="muted">Placed {{ $order->placed_at?->format('M j, Y') }}</div>
        </div>
        <div class="right">
            <strong>{{ $store['store.name'] ?? config('app.name') }}</strong>
            <div>{{ $store['store.email'] ?? '' }}</div>
            <div>{{ $store['store.phone'] ?? '' }}</div>
            <div>{{ $store['store.address'] ?? '' }}</div>
        </div>
    </div>

    @foreach ($order->addresses->filter(fn ($address) => $address->type->value === 'shipping') as $address)
        <div class="box">
            <h2>Ship to</h2>
            <div>{{ $address->first_name }} {{ $address->last_name }}</div>
            @if ($address->company)<div>{{ $address->company }}</div>@endif
            <div>{{ $address->line_1 }}</div>
            @if ($address->line_2)<div>{{ $address->line_2 }}</div>@endif
            <div>{{ $address->city }}@if ($address->state), {{ $address->state }}@endif {{ $address->postal_code }}</div>
            <div>{{ $address->country }}</div>
            @if ($address->phone)<div>{{ $address->phone }}</div>@endif
        </div>
    @endforeach

    <table>
        <thead>
        <tr>
            <th>Item</th>
            <th>SKU</th>
            <th class="right">Qty</th>
        </tr>
        </thead>
        <tbody>
        @foreach ($order->items as $item)
            <tr>
                <td>
                    <strong>{{ $item->product_name }}</strong>
                    @php($snapshot = $item->product_snapshot ?? [])
                    <div class="snapshot">
                        @foreach (['card_name', 'set_name', 'set_code', 'set_code_printing', 'card_number', 'rarity', 'edition', 'language', 'condition', 'sealed_type', 'card_set_name', 'card_count', 'accessory_type', 'brand', 'model', 'format'] as $field)
                            @if (!empty($snapshot[$field]))
                                <span>{{ ucfirst(str_replace('_', ' ', $field)) }}: {{ $snapshot[$field] }}</span> · 
                            @endif
                        @endforeach
                    </div>
                </td>
                <td>{{ $item->sku }}</td>
                <td class="right">{{ $item->quantity }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>

    @if ($order->customer_note)
        <div class="box">
            <h2>Customer note</h2>
            <p>{{ $order->customer_note }}</p>
        </div>
    @endif
</div>
</body>
</html>
