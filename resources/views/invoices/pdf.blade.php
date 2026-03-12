<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Invoice {{ $invoice->invoice_number }}</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 12px;
            line-height: 1.5;
            color: #333;
            background: #fff;
        }
        .invoice-container {
            max-width: 800px;
            margin: 0 auto;
            padding: 30px;
        }
        
        /* Header */
        .header {
            display: table;
            width: 100%;
            margin-bottom: 30px;
            border-bottom: 2px solid #4f46e5;
            padding-bottom: 20px;
        }
        .header-left {
            display: table-cell;
            width: 50%;
            vertical-align: top;
        }
        .header-right {
            display: table-cell;
            width: 50%;
            vertical-align: top;
            text-align: right;
        }
        .company-name {
            font-size: 24px;
            font-weight: bold;
            color: #4f46e5;
            margin-bottom: 5px;
        }
        .company-info {
            font-size: 11px;
            color: #666;
        }
        .invoice-title {
            font-size: 28px;
            font-weight: bold;
            color: #333;
            margin-bottom: 5px;
        }
        .invoice-number {
            font-size: 14px;
            color: #666;
        }
        
        /* Status Badge */
        .status-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: bold;
            text-transform: uppercase;
            margin-top: 10px;
        }
        .status-draft { background: #e5e7eb; color: #374151; }
        .status-sent { background: #dbeafe; color: #1d4ed8; }
        .status-paid { background: #d1fae5; color: #059669; }
        .status-overdue { background: #fee2e2; color: #dc2626; }
        .status-cancelled { background: #f3f4f6; color: #6b7280; }
        
        /* Info Sections */
        .info-section {
            display: table;
            width: 100%;
            margin-bottom: 30px;
        }
        .info-box {
            display: table-cell;
            width: 50%;
            vertical-align: top;
        }
        .info-box-right {
            text-align: right;
        }
        .info-label {
            font-size: 10px;
            text-transform: uppercase;
            color: #666;
            margin-bottom: 5px;
            font-weight: bold;
        }
        .info-value {
            font-size: 12px;
            color: #333;
        }
        .customer-name {
            font-size: 14px;
            font-weight: bold;
            color: #333;
        }
        
        /* Items Table */
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 30px;
        }
        .items-table th {
            background: #4f46e5;
            color: #fff;
            padding: 12px 15px;
            text-align: left;
            font-size: 11px;
            text-transform: uppercase;
            font-weight: bold;
        }
        .items-table th:last-child,
        .items-table td:last-child {
            text-align: right;
        }
        .items-table td {
            padding: 12px 15px;
            border-bottom: 1px solid #e5e7eb;
        }
        .items-table tr:nth-child(even) {
            background: #f9fafb;
        }
        .item-description {
            font-weight: 500;
        }
        
        /* Totals */
        .totals-section {
            display: table;
            width: 100%;
            margin-bottom: 30px;
        }
        .totals-spacer {
            display: table-cell;
            width: 50%;
        }
        .totals-box {
            display: table-cell;
            width: 50%;
        }
        .totals-table {
            width: 100%;
        }
        .totals-table tr td {
            padding: 8px 15px;
        }
        .totals-table tr td:first-child {
            text-align: left;
            color: #666;
        }
        .totals-table tr td:last-child {
            text-align: right;
            font-weight: 500;
        }
        .totals-table .total-row {
            background: #4f46e5;
            color: #fff;
        }
        .totals-table .total-row td {
            font-size: 14px;
            font-weight: bold;
            padding: 12px 15px;
        }
        
        /* Notes & Terms */
        .notes-section {
            margin-bottom: 20px;
            padding: 15px;
            background: #f9fafb;
            border-radius: 5px;
        }
        .notes-title {
            font-size: 11px;
            text-transform: uppercase;
            color: #666;
            margin-bottom: 5px;
            font-weight: bold;
        }
        .notes-content {
            font-size: 11px;
            color: #333;
        }
        
        /* Footer */
        .footer {
            text-align: center;
            padding-top: 20px;
            border-top: 1px solid #e5e7eb;
            font-size: 10px;
            color: #666;
        }
        
        /* Amount Due Box */
        .amount-due-box {
            background: #fef3c7;
            border: 2px solid #f59e0b;
            border-radius: 5px;
            padding: 15px;
            text-align: center;
            margin-bottom: 20px;
        }
        .amount-due-label {
            font-size: 11px;
            text-transform: uppercase;
            color: #92400e;
            margin-bottom: 5px;
        }
        .amount-due-value {
            font-size: 24px;
            font-weight: bold;
            color: #92400e;
        }
    </style>
</head>
<body>
    <div class="invoice-container">
        <!-- Header -->
        <div class="header">
            <div class="header-left">
                <div class="company-name">{{ $company['company_name'] }}</div>
                <div class="company-info">
                    @if($company['company_address'])
                        {{ $company['company_address'] }}<br>
                    @endif
                    @if($company['company_email'])
                        {{ $company['company_email'] }}<br>
                    @endif
                    @if($company['company_phone'])
                        {{ $company['company_phone'] }}<br>
                    @endif
                    @if($company['tax_number'])
                        Tax ID: {{ $company['tax_number'] }}
                    @endif
                </div>
            </div>
            <div class="header-right">
                <div class="invoice-title">INVOICE</div>
                <div class="invoice-number">#{{ $invoice->invoice_number }}</div>
                <span class="status-badge status-{{ $invoice->status }}">
                    {{ ucfirst($invoice->status) }}
                </span>
            </div>
        </div>

        <!-- Bill To & Invoice Details -->
        <div class="info-section">
            <div class="info-box">
                <div class="info-label">Bill To</div>
                <div class="customer-name">{{ $invoice->customer->user->name ?? 'Customer' }}</div>
                <div class="info-value">
                    @if($invoice->customer->user->email ?? null)
                        {{ $invoice->customer->user->email }}<br>
                    @endif
                    @if($invoice->customer->user->phone ?? null)
                        {{ $invoice->customer->user->phone }}<br>
                    @endif
                    @if($invoice->customer->user->address ?? null)
                        {{ $invoice->customer->user->address }}
                    @endif
                </div>
            </div>
            <div class="info-box info-box-right">
                <div style="margin-bottom: 10px;">
                    <div class="info-label">Issue Date</div>
                    <div class="info-value">{{ $invoice->issue_date->format('M d, Y H:i') }}</div>
                </div>
                <div style="margin-bottom: 10px;">
                    <div class="info-label">Due Date</div>
                    <div class="info-value">{{ $invoice->due_date->format('M d, Y H:i') }}</div>
                </div>
                @if($invoice->subscription)
                <div>
                    <div class="info-label">Subscription</div>
                    <div class="info-value">{{ $invoice->subscription->package_snapshot['name'] ?? 'N/A' }}</div>
                </div>
                @endif
            </div>
        </div>

        <!-- Items Table -->
        <table class="items-table">
            <thead>
                <tr>
                    <th style="width: 50%;">Description</th>
                    <th style="width: 15%;">Quantity</th>
                    <th style="width: 17%;">Unit Price</th>
                    <th style="width: 18%;">Amount</th>
                </tr>
            </thead>
            <tbody>
                @foreach($items as $item)
                <tr>
                    <td class="item-description">{{ $item['description'] }}</td>
                    <td>{{ number_format($item['quantity'], 2) }}</td>
                    <td>{{ $invoice->currency }} {{ number_format($item['unit_price'], 2) }}</td>
                    <td>{{ $invoice->currency }} {{ number_format($item['total'] ?? ($item['quantity'] * $item['unit_price']), 2) }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>

        <!-- Totals -->
        <div class="totals-section">
            <div class="totals-spacer"></div>
            <div class="totals-box">
                <table class="totals-table">
                    <tr>
                        <td>Subtotal</td>
                        <td>{{ $invoice->currency }} {{ number_format($invoice->subtotal, 2) }}</td>
                    </tr>
                    @if($invoice->tax_rate > 0)
                    <tr>
                        <td>Tax ({{ number_format($invoice->tax_rate, 1) }}%)</td>
                        <td>{{ $invoice->currency }} {{ number_format($invoice->tax_amount, 2) }}</td>
                    </tr>
                    @endif
                    @if($invoice->discount_amount > 0)
                    <tr>
                        <td>Discount</td>
                        <td>-{{ $invoice->currency }} {{ number_format($invoice->discount_amount, 2) }}</td>
                    </tr>
                    @endif
                    <tr class="total-row">
                        <td>Total</td>
                        <td>{{ $invoice->currency }} {{ number_format($invoice->total, 2) }}</td>
                    </tr>
                </table>
            </div>
        </div>

        <!-- Amount Due (if not paid) -->
        @if(!$invoice->isPaid())
        <div class="amount-due-box">
            <div class="amount-due-label">Amount Due</div>
            <div class="amount-due-value">{{ $invoice->currency }} {{ number_format($invoice->amount_due, 2) }}</div>
        </div>
        @endif

        <!-- Notes -->
        @if($invoice->notes)
        <div class="notes-section">
            <div class="notes-title">Notes</div>
            <div class="notes-content">{{ $invoice->notes }}</div>
        </div>
        @endif

        <!-- Terms -->
        @if($invoice->terms || $company['invoice_terms'])
        <div class="notes-section">
            <div class="notes-title">Terms & Conditions</div>
            <div class="notes-content">{{ $invoice->terms ?? $company['invoice_terms'] }}</div>
        </div>
        @endif

        <!-- Footer -->
        <div class="footer">
            <p>Thank you for your business!</p>
            <p>{{ $company['company_name'] }} | {{ $company['company_email'] }} | {{ $company['company_phone'] }}</p>
        </div>
    </div>
</body>
</html>

