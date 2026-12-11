<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tiket dapur - {{ $order->table_number ? 'Meja '.$order->table_number : $order->invoice_number }}</title>
    {{-- Print-only exception: big, high-contrast text that thermal printers (ESC/POS drivers) render cleanly. --}}
    <style>
        @page { margin: 0; }
        * { box-sizing: border-box; }
        body { width: 58mm; margin: 0 auto; padding: 4mm; background: #fff; color: #000; font-family: "Courier New", Courier, monospace; font-size: 13px; line-height: 1.3; overflow-wrap: anywhere; }
        body.paper-80 { width: 80mm; font-size: 15px; }
        h1, h2, p { margin: 0; }
        .center { text-align: center; }
        .big { font-size: 22px; font-weight: bold; letter-spacing: 1px; }
        .meta { font-size: 11px; }
        .divider { border-bottom: 2px dashed #000; margin: 8px 0; }
        .item { display: flex; gap: 8px; margin: 6px 0; break-inside: avoid; }
        .qty { min-width: 3ch; font-size: 18px; font-weight: bold; }
        .name { font-weight: bold; text-transform: uppercase; }
        .detail { font-size: 12px; }
        .actions { margin-bottom: 14px; text-align: center; }
        .actions button { min-height: 40px; border: 1px solid #d7e2d9; border-radius: 8px; background: #f3f7f3; padding: 8px 16px; color: #18372d; font: inherit; font-weight: 700; cursor: pointer; }
        @media print { .actions { display: none !important; } }
    </style>
</head>

<body class="{{ $paper === 80 ? 'paper-80' : 'paper-58' }}">
    <div class="actions">
        <button onclick="window.print()">CETAK</button>
        <button onclick="window.close()">TUTUP</button>
    </div>
    <p class="center meta">TIKET DAPUR</p>
    <h1 class="center big">{{ $order->order_type === 'dine_in' ? ($order->table_number ? 'MEJA '.strtoupper($order->table_number) : 'MAKAN DI TEMPAT') : ($order->order_type === 'delivery' ? 'DIANTAR' : 'BAWA PULANG') }}</h1>
    <p class="center meta">{{ ($order->sold_at ?? $order->created_at)->timezone(config('app.timezone'))->format('d/m H:i') }} · {{ \Illuminate\Support\Str::limit($order->invoice_number, 16, '') }}</p>
    <div class="divider"></div>
    @foreach ($items as $item)
        <div class="item">
            <span class="qty">{{ \App\Support\NumberFormat::quantity($item->quantity) }}×</span>
            <div>
                <p class="name">{{ $item->product_name }}</p>
                @foreach ($item->addons ?? [] as $addon)<p class="detail">+ {{ $addon['name'] }}</p>@endforeach
                @if ($item->note)<p class="detail">* {{ $item->note }}</p>@endif
            </div>
        </div>
    @endforeach
    @if ($order->note)
        <div class="divider"></div>
        <p class="detail">CATATAN: {{ $order->note }}</p>
    @endif
    <div class="divider"></div>
    <p class="center meta">Kasir: {{ $order->user->name ?? '-' }}</p>
    <script>
        window.addEventListener('load', () => window.print());
    </script>
</body>

</html>
