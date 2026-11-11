<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
    body { font-family: Helvetica, Arial, sans-serif; font-size: 11px; color: #212529; }
    .header { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #b80330; padding-bottom: 10px; margin-bottom: 15px; }
    .company-box { display: flex; align-items: center; gap: 14px; border: 2px solid #b80330; border-radius: 6px; padding: 10px 16px; }
    .company { font-size: 18px; font-weight: bold; color: #b80330; }
    .doc-title { font-size: 20px; font-weight: bold; text-align: right; color: #212529; }
    .doc-number { font-size: 13px; text-align: right; color: #6c757d; }
    table { width: 100%; border-collapse: collapse; margin-top: 10px; }
    th { background: #f8f9fa; border-bottom: 2px solid #dee2e6; text-align: left; padding: 6px 8px; font-size: 10px; text-transform: uppercase; }
    td { padding: 6px 8px; border-bottom: 1px solid #f1f3f5; }
    .text-end { text-align: right; }
    .totals td { border: none; font-weight: bold; }
    .meta-grid { display: flex; justify-content: space-between; margin-bottom: 15px; }
    .meta-box { font-size: 11px; }
    .meta-box .label { color: #6c757d; font-size: 9px; text-transform: uppercase; }
    .signatures { margin-top: 40px; display: flex; justify-content: space-between; font-size: 10px; }
    .company-logo { width: 150px; height: 62px; object-fit: contain; }
    .reason-box { margin-top: 15px; font-size: 11px; }
    .reason-box .label { color: #6c757d; font-size: 9px; text-transform: uppercase; }
</style>
</head>
<body>

@php $invoice = $creditNote->salesInvoice; @endphp

<div class="header">
    <div class="company-box">
        <div>
            @if (file_exists(public_path('logo.png')))
                <img src="{{ public_path('logo.png') }}" class="company-logo">
            @endif
            <div style="font-size:8px;font-style:italic;color:#b80330;white-space:nowrap;margin-top:2px;">A Greater Vision. A Healthier World</div>
        </div>
        <div>
            <div style="font-size:9px;color:#6c757d;">
                {{ config('company.address') }}
                @if (config('company.tin')) &nbsp;·&nbsp; TIN: {{ config('company.tin') }} @endif
                @if (config('company.vendor_number')) &nbsp;·&nbsp; Vendor No: {{ config('company.vendor_number') }} @endif
                <br>
                @if (config('company.phone_mobile') ?: config('company.phone_sales') ?: config('company.phone')) Tel: {{ config('company.phone_mobile') ?: config('company.phone_sales') ?: config('company.phone') }} @endif
                @if (config('company.email_sales') ?: config('company.email')) &nbsp;·&nbsp; {{ config('company.email_sales') ?: config('company.email') }} @endif
            </div>
        </div>
    </div>
    <div>
        <div class="doc-title">CREDIT NOTE</div>
        <div class="doc-number">{{ $creditNote->credit_note_number }}</div>
    </div>
</div>

<div class="meta-grid">
    <div class="meta-box">
        <div class="label">To</div>
        <div><strong>{{ $invoice?->client?->name }}</strong></div>
        <div>{{ $invoice?->client?->fullAddress() }}</div>
        <div>VAT: {{ $invoice?->client?->vat_number ?? '—' }} &nbsp; TIN: {{ $invoice?->client?->tin ?? '—' }}</div>
    </div>
    <div class="meta-box" style="text-align:right;">
        <div><span class="label">Credit Note Date:</span> {{ $creditNote->created_at?->format('Y-m-d') }}</div>
        <div><span class="label">Currency:</span> {{ $invoice?->currency() }}</div>
        <div><span class="label">Against Invoice:</span> {{ $invoice?->invoice_number }}</div>
        <div><span class="label">Type:</span> {{ $creditNote->isGoodsReturn() ? 'Goods Return' : 'Manual Adjustment' }}</div>
    </div>
</div>

@if ($creditNote->isGoodsReturn())
    <table>
        <thead>
            <tr>
                <th>Product</th>
                <th>Batch</th>
                <th>Expiry</th>
                <th class="text-end">Qty</th>
                <th class="text-end">Unit Price</th>
                <th class="text-end">VAT</th>
                <th class="text-end">Line Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($creditNote->items as $item)
                <tr>
                    <td>{{ $item->product_code }} — {{ $item->product_description }}</td>
                    <td>{{ $item->batch_number ?? $item->stockBatch?->batch_number }}</td>
                    <td>{{ $item->expiry_date?->format('Y-m-d') }}</td>
                    <td class="text-end">{{ $item->qty }}</td>
                    <td class="text-end">{{ number_format($item->unit_price, 2) }}</td>
                    <td class="text-end">{{ number_format($item->tax_amount, 2) }}</td>
                    <td class="text-end">{{ number_format($item->line_total, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot class="totals">
            <tr><td colspan="6" class="text-end">Credit Note Total ({{ $invoice?->currency() }})</td><td class="text-end">{{ number_format($creditNote->amount, 2) }}</td></tr>
        </tfoot>
    </table>
@else
    <table>
        <thead>
            <tr>
                <th>Description</th>
                <th class="text-end">Amount</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Manual adjustment against invoice {{ $invoice?->invoice_number }}</td>
                <td class="text-end">{{ number_format($creditNote->amount, 2) }}</td>
            </tr>
        </tbody>
        <tfoot class="totals">
            <tr><td class="text-end">Credit Note Total ({{ $invoice?->currency() }})</td><td class="text-end">{{ number_format($creditNote->amount, 2) }}</td></tr>
        </tfoot>
    </table>
@endif

<div class="reason-box">
    <div class="label">Reason</div>
    <div>{{ $creditNote->reason }}</div>
</div>

@include('pdf.partials.banking-details')

<div class="signatures">
    <div>Authorised By: {{ $creditNote->createdBy?->name ?? '______________________' }}</div>
    <div>Date: {{ $creditNote->created_at?->format('Y-m-d') }}</div>
</div>

</body>
</html>
