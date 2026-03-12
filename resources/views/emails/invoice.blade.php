<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice {{ $invoice->invoice_number }}</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            line-height: 1.6;
            color: #333;
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
            background-color: #f5f5f5;
        }
        .email-container {
            background: #fff;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .email-header {
            background: linear-gradient(135deg, #4f46e5, #7c3aed);
            color: #fff;
            padding: 30px;
            text-align: center;
        }
        .email-header h1 {
            margin: 0 0 10px 0;
            font-size: 24px;
        }
        .email-header p {
            margin: 0;
            opacity: 0.9;
        }
        .email-body {
            padding: 30px;
        }
        .greeting {
            font-size: 18px;
            margin-bottom: 20px;
        }
        .invoice-details {
            background: #f9fafb;
            border-radius: 8px;
            padding: 20px;
            margin: 20px 0;
        }
        .invoice-details table {
            width: 100%;
        }
        .invoice-details td {
            padding: 8px 0;
        }
        .invoice-details td:first-child {
            color: #666;
        }
        .invoice-details td:last-child {
            text-align: right;
            font-weight: 600;
        }
        .total-row {
            border-top: 2px solid #e5e7eb;
            font-size: 18px;
        }
        .total-row td {
            padding-top: 15px !important;
        }
        .cta-button {
            display: inline-block;
            background: #4f46e5;
            color: #fff !important;
            text-decoration: none;
            padding: 14px 30px;
            border-radius: 8px;
            font-weight: 600;
            margin: 20px 0;
        }
        .cta-button:hover {
            background: #4338ca;
        }
        .email-footer {
            background: #f9fafb;
            padding: 20px 30px;
            text-align: center;
            font-size: 13px;
            color: #666;
        }
        .status-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
        }
        .status-sent { background: #dbeafe; color: #1d4ed8; }
        .status-overdue { background: #fee2e2; color: #dc2626; }
    </style>
</head>
<body>
    <div class="email-container">
        <div class="email-header">
            <h1>{{ $company['company_name'] }}</h1>
            <p>Invoice #{{ $invoice->invoice_number }}</p>
        </div>
        
        <div class="email-body">
            <p class="greeting">Hello {{ $invoice->customer->user->name ?? 'Valued Customer' }},</p>
            
            <p>Please find attached your invoice <strong>#{{ $invoice->invoice_number }}</strong>. Here's a summary:</p>
            
            <div class="invoice-details">
                <table>
                    <tr>
                        <td>Invoice Number</td>
                        <td>#{{ $invoice->invoice_number }}</td>
                    </tr>
                    <tr>
                        <td>Issue Date</td>
                        <td>{{ $invoice->issue_date->format('M d, Y H:i') }}</td>
                    </tr>
                    <tr>
                        <td>Due Date</td>
                        <td>{{ $invoice->due_date->format('M d, Y H:i') }}</td>
                    </tr>
                    <tr>
                        <td>Status</td>
                        <td>
                            <span class="status-badge status-{{ $invoice->status }}">
                                {{ ucfirst($invoice->status) }}
                            </span>
                        </td>
                    </tr>
                    <tr>
                        <td>Subtotal</td>
                        <td>{{ $invoice->currency }} {{ number_format($invoice->subtotal, 2) }}</td>
                    </tr>
                    @if($invoice->tax_amount > 0)
                    <tr>
                        <td>Tax</td>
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
                        <td><strong>Total Amount</strong></td>
                        <td><strong>{{ $invoice->currency }} {{ number_format($invoice->total, 2) }}</strong></td>
                    </tr>
                </table>
            </div>

            <p>The invoice PDF is attached to this email for your records.</p>

            @if($invoice->due_date->isPast())
            <p style="color: #dc2626;"><strong>Note:</strong> This invoice is overdue. Please make the payment at your earliest convenience to avoid any service interruptions.</p>
            @else
            <p>Please ensure payment is made by <strong>{{ $invoice->due_date->format('M d, Y H:i') }}</strong>.</p>
            @endif

            <p>If you have any questions about this invoice, please don't hesitate to contact us.</p>

            <p>Thank you for your business!</p>

            <p>Best regards,<br>
            <strong>{{ $company['company_name'] }}</strong></p>
        </div>
        
        <div class="email-footer">
            <p>{{ $company['company_name'] }}</p>
            @if($company['company_address'])
            <p>{{ $company['company_address'] }}</p>
            @endif
            <p>
                @if($company['company_email'])
                {{ $company['company_email'] }}
                @endif
                @if($company['company_phone'])
                | {{ $company['company_phone'] }}
                @endif
            </p>
        </div>
    </div>
</body>
</html>

