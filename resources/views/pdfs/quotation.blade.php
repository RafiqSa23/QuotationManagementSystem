<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $quotation->quotation_number }}</title>
    <style>
        @page {
            size: A4;
            margin: 16mm 12mm;
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 9.5px;
            color: #111827;
            line-height: 1.4;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        .letterhead td {
            vertical-align: top;
        }

        .logo {
            width: 90px;
            padding-right: 12px;
        }

        .logo img {
            max-height: 70px;
            max-width: 150px;
        }

        .company-name {
            font-size: 16px;
            font-weight: bold;
            margin-bottom: 2px;
        }

        .company-line {
            margin-bottom: 1px;
        }

        .letterhead-rule {
            border-bottom: 2px solid #111827;
            margin: 8px 0 12px 0;
        }

        .section-title {
            font-size: 10px;
            font-weight: bold;
            margin-bottom: 4px;
            text-transform: uppercase;
        }

        .meta td {
            vertical-align: top;
        }

        .meta-label {
            width: 100px;
            color: #4b5563;
        }

        .doc-title {
            font-size: 14px;
            font-weight: bold;
            margin-bottom: 8px;
        }

        .items-table {
            margin-top: 14px;
            font-size: 8.5px;
        }

        .items-table thead {
            display: table-header-group;
        }

        .items-table tbody tr {
            page-break-inside: avoid;
        }

        .items-table th,
        .items-table td {
            border: 1px solid #d1d5db;
            padding: 4px 5px;
            vertical-align: top;
        }

        .items-table th {
            background-color: #f3f4f6;
            font-weight: bold;
            text-align: left;
        }

        .items-table .right {
            text-align: right;
            white-space: nowrap;
        }

        .items-table .center {
            text-align: center;
        }

        .item-name {
            font-weight: bold;
        }

        .item-description {
            color: #4b5563;
            font-size: 8px;
            margin-top: 1px;
        }

        .summary {
            margin-top: 10px;
            width: 48%;
            margin-left: 52%;
            page-break-inside: avoid;
        }

        .summary td {
            padding: 3px 5px;
        }

        .summary .right {
            text-align: right;
            white-space: nowrap;
        }

        .summary .total td {
            border-top: 2px solid #111827;
            font-weight: bold;
            padding-top: 5px;
        }

        .sections {
            margin-top: 18px;
            page-break-inside: avoid;
        }

        .sections td {
            vertical-align: top;
            width: 50%;
            padding-right: 12px;
        }

        .pre-line {
            white-space: pre-line;
        }

        .signature {
            margin-top: 26px;
            page-break-inside: avoid;
        }

        .signature td {
            vertical-align: top;
        }

        .signature-box {
            width: 220px;
        }

        .signature-space {
            height: 64px;
        }

        .signature-line {
            border-bottom: 1px solid #111827;
            padding-bottom: 2px;
            margin-bottom: 2px;
        }
    </style>
</head>
<body>
    @php
        $rupiah = fn ($value): string => 'Rp '.number_format((float) $value, 0, ',', '.');
        $quantity = fn ($value): string => str_replace('.', ',', rtrim(rtrim(number_format((float) $value, 2, '.', ''), '0'), '.'));
    @endphp

    <table class="letterhead">
        <tr>
            @if ($logoPath)
                <td class="logo">@inlinedImage($logoPath)</td>
            @endif
            <td>
                <div class="company-name">{{ $profile?->name ?? '-' }}</div>
                @if ($profile?->npwp)
                    <div class="company-line">NPWP: {{ $profile->npwp }}</div>
                @endif
                <div class="company-line">{!! nl2br(e($profile?->address ?? '-')) !!}</div>
                <div class="company-line">
                    Telp: {{ $profile?->phone ?? '-' }}
                    @if ($profile?->email)
                        &middot; Email: {{ $profile->email }}
                    @endif
                </div>
            </td>
        </tr>
    </table>
    <div class="letterhead-rule"></div>

    <table class="meta">
        <tr>
            <td style="width: 55%; padding-right: 16px;">
                <div class="section-title">Kepada</div>
                <div style="font-weight: bold; font-size: 11px;">{{ $quotation->customer?->company_name ?? '-' }}</div>
                <div>
                    {{ $quotation->customer?->pic_name ?? '-' }}
                    @if ($quotation->customer?->pic_title)
                        ({{ $quotation->customer->pic_title }})
                    @endif
                </div>
                <div class="pre-line">{{ $quotation->customer?->billing_address ?? '-' }}</div>
                @if ($quotation->customer?->npwp)
                    <div>NPWP: {{ $quotation->customer->npwp }}</div>
                @endif
                @if ($quotation->customer?->phone)
                    <div>Telp: {{ $quotation->customer->phone }}</div>
                @endif
                @if ($quotation->customer?->email)
                    <div>Email: {{ $quotation->customer->email }}</div>
                @endif
            </td>
            <td style="width: 45%;">
                <div class="doc-title">QUOTATION</div>
                <table class="meta">
                    <tr>
                        <td class="meta-label">Nomor</td>
                        <td>: {{ $quotation->quotation_number }}</td>
                    </tr>
                    <tr>
                        <td class="meta-label">Tanggal</td>
                        <td>: {{ $quotation->quotation_date->format('d/m/Y') }}</td>
                    </tr>
                    <tr>
                        <td class="meta-label">Berlaku Sampai</td>
                        <td>: {{ $quotation->valid_until->format('d/m/Y') }}</td>
                    </tr>
                    <tr>
                        <td class="meta-label">Termin Pembayaran</td>
                        <td>: {{ $quotation->payment_terms }}</td>
                    </tr>
                    <tr>
                        <td class="meta-label">Status</td>
                        <td>: {{ $quotation->status->label() }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <div class="section-title" style="margin-top: 16px;">Rincian Item</div>
    <table class="items-table">
        <thead>
            <tr>
                <th style="width: 3%;" class="center">No</th>
                <th style="width: 31%;">Item</th>
                <th style="width: 7%;">Satuan</th>
                <th style="width: 7%;" class="right">Qty</th>
                <th style="width: 13%;" class="right">Harga Satuan</th>
                <th style="width: 12%;" class="right">Discount</th>
                <th style="width: 8%;" class="center">PPN</th>
                <th style="width: 15%;" class="right">Line Total</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($quotation->items as $index => $item)
                <tr>
                    <td class="center">{{ $index + 1 }}</td>
                    <td>
                        <div class="item-name">{{ $item->item_name }}</div>
                        @if ($item->description)
                            <div class="item-description">{!! nl2br(e($item->description)) !!}</div>
                        @endif
                    </td>
                    <td>{{ $item->unit }}</td>
                    <td class="right">{{ $quantity($item->quantity) }}</td>
                    <td class="right">{{ $rupiah($item->unit_price) }}</td>
                    <td class="right">
                        @if ((float) $item->discount_amount > 0)
                            - {{ $rupiah($item->discount_amount) }}
                        @else
                            -
                        @endif
                    </td>
                    <td class="center">{{ $item->is_taxable ? 'PPN' : 'Non-PPN' }}</td>
                    <td class="right">{{ $rupiah($item->line_total) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="center">Tidak ada item.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <table class="summary">
        <tr>
            <td>Subtotal</td>
            <td class="right">{{ $rupiah($quotation->subtotal) }}</td>
        </tr>
        <tr>
            <td>Discount</td>
            <td class="right">- {{ $rupiah($quotation->discount_amount) }}</td>
        </tr>
        <tr>
            <td>DPP</td>
            <td class="right">{{ $rupiah($quotation->dpp_amount) }}</td>
        </tr>
        <tr>
            <td>PPN ({{ $quotation->tax_rate }}%)</td>
            <td class="right">{{ $rupiah($quotation->tax_amount) }}</td>
        </tr>
        <tr class="total">
            <td>Grand Total</td>
            <td class="right">{{ $rupiah($quotation->grand_total) }}</td>
        </tr>
    </table>

    <table class="sections">
        <tr>
            <td>
                <div class="section-title">Informasi Rekening</div>
                <div class="pre-line">{{ $profile?->bank_account_info ?: '-' }}</div>
            </td>
            <td>
                <div class="section-title">Syarat &amp; Ketentuan</div>
                <div class="pre-line">{{ $terms ?: '-' }}</div>
            </td>
        </tr>
    </table>

    <table class="signature">
        <tr>
            <td style="width: 55%;"></td>
            <td class="signature-box">
                <div>Hormat kami,</div>
                <div class="signature-space"></div>
                <div class="signature-line">Tanda Tangan</div>
                <div>{{ $profile?->name ?? '-' }}</div>
            </td>
        </tr>
    </table>
</body>
</html>
