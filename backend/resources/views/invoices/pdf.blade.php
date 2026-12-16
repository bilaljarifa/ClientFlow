<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Invoice {{ $invoice->invoice_number }}</title>
    <style>
        @page { margin: 45pt 42pt; }
        body { font: 10pt/1.45 "DejaVu Sans", sans-serif; color: #202e39; }
        .brand { color: #175d55; font-size: 14pt; font-weight: bold; }
        h1 { margin: 16pt 0 0; font-size: 30pt; }
        .number { margin: 0 0 19pt; color: #485762; }
        .details { border-top: 2pt solid #175d55; margin-bottom: 23pt; padding-top: 12pt; }
        .label { font-size: 9pt; font-weight: bold; color: #445b63; }
        .customer { font-weight: bold; margin-top: 4pt; }
        .address { white-space: pre-wrap; overflow-wrap: break-word; }
        .dates { margin: 12pt 0 0; }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        th, td { text-align: left; padding: 7pt 4pt; vertical-align: top; overflow-wrap: break-word; }
        th { font-size: 9pt; color: #fff; background: #244c48; }
        td { border-bottom: 0.6pt solid #c8d4d1; }
        th.num, td.num { text-align: right; }
        .total { text-align: right; font-size: 14pt; margin: 15pt 0 0; font-weight: bold; color: #175d55; }
    </style>
</head>
<body>
    <div class="brand">ClientFlow</div>
    <h1>Invoice</h1>
    <p class="number">{{ $invoice->invoice_number }}</p>
    <div class="details">
        <div class="label">Bill to</div>
        <div class="customer">{{ $invoice->billed_name }}</div>
        <div class="address">{{ $invoice->billed_address }}</div>
        <p class="dates"><strong>Issued</strong> {{ substr($invoice->issued_at, 0, 10) }}
            @if ($invoice->due_date)
                &nbsp;&nbsp;&nbsp; <strong>Due</strong> {{ $invoice->due_date }}
            @endif
        </p>
    </div>
    <table>
        <thead>
            <tr>
                <th style="width: 38%">Description</th>
                <th class="num" style="width: 15%">Quantity</th>
                <th class="num" style="width: 20%">Unit price</th>
                <th class="num" style="width: 27%">Amount</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($invoice->items as $item)
                <tr>
                    <td>{{ $item->description }}</td>
                    <td class="num">{{ $item->quantity }}</td>
                    <td class="num">{{ $item->unit_price }}</td>
                    <td class="num">{{ $item->line_total }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
    <p class="total">Total &nbsp; {{ $invoice->total }} {{ $invoice->currency }}</p>
</body>
</html>
