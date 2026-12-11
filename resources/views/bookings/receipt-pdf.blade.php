<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('payment.receipt_title') }} — {{ $booking->reference }}</title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 12px;
            line-height: 1.5;
            color: #162636;
            margin: 0;
            padding: 28px 32px;
        }
        .header-table { width: 100%; border-collapse: collapse; margin-bottom: 22px; border-bottom: 2px solid #204060; padding-bottom: 16px; }
        .header-table td { vertical-align: middle; padding-bottom: 14px; }
        .brand-logo { height: 48px; vertical-align: middle; border-radius: 6px; }
        .brand-name { font-size: 20px; font-weight: bold; color: #204060; margin: 0; }
        .brand-tag { font-size: 10px; color: #647787; margin-top: 2px; }
        .receipt-title { font-size: 16px; font-weight: bold; color: #204060; text-align: right; margin: 0; }
        .receipt-ref { font-size: 12px; color: #475b6d; text-align: right; margin-top: 3px; }
        .paid-pill {
            display: inline-block;
            margin-top: 6px;
            padding: 3px 10px;
            border-radius: 999px;
            background: #e6f5ee;
            color: #157347;
            font-size: 10px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .info-table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        .info-table td { width: 50%; vertical-align: top; padding: 12px 14px; border: 1px solid #dde5ed; background: #f8fafc; }
        .section-label { font-size: 10px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.6px; color: #8a6416; margin-bottom: 6px; }
        .info-line { margin: 2px 0; }
        .meta-bar { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        .meta-bar td { padding: 9px 12px; border: 1px solid #dde5ed; background: #fff; font-size: 11px; }
        .meta-bar .meta-key { color: #647787; display: block; font-size: 10px; }
        .meta-bar .meta-val { font-weight: bold; color: #162636; }
        .items-table { width: 100%; border-collapse: collapse; margin-bottom: 18px; }
        .items-table th {
            text-align: left;
            padding: 10px 12px;
            background: #204060;
            color: #fff;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .items-table th.num, .items-table td.num { text-align: right; }
        .items-table td { padding: 10px 12px; border-bottom: 1px solid #e5ebf1; }
        .items-table tr.total-row td {
            border-top: 2px solid #204060;
            border-bottom: 0;
            background: #fffaf0;
            font-size: 14px;
            font-weight: bold;
            color: #204060;
            padding-top: 12px;
            padding-bottom: 12px;
        }
        .notes-box { padding: 10px 12px; border: 1px solid #dde5ed; background: #f8fafc; margin-bottom: 20px; font-size: 11px; }
        .footer { border-top: 1px solid #e5ebf1; padding-top: 12px; font-size: 10px; color: #647787; text-align: center; }
    </style>
</head>
<body>
    <table class="header-table">
        <tr>
            <td>
                <table>
                    <tr>
                        @if ($logoDataUri)
                            <td style="padding-right:10px;padding-bottom:0;">
                                <img src="{{ $logoDataUri }}" alt="{{ config('app.name') }}" class="brand-logo">
                            </td>
                        @endif
                        <td style="padding-bottom:0;">
                            <div class="brand-name">{{ config('app.name') }}</div>
                            <div class="brand-tag">{{ __('brand.tagline') }}</div>
                        </td>
                    </tr>
                </table>
            </td>
            <td style="text-align:right;">
                <div class="receipt-title">{{ __('payment.receipt_title') }}</div>
                <div class="receipt-ref">{{ __('payment.receipt_no') }}: <strong>{{ $booking->reference }}</strong></div>
                <span class="paid-pill">{{ $booking->paymentStatusLabel() }}</span>
            </td>
        </tr>
    </table>

    <table class="info-table">
        <tr>
            <td>
                <div class="section-label">{{ __('payment.billed_to') }}</div>
                <div class="info-line"><strong>{{ $booking->guest_name }}</strong></div>
                <div class="info-line">{{ $booking->guest_email }}</div>
                @if ($booking->guest_phone)
                    <div class="info-line">{{ $booking->guest_phone }}</div>
                @endif
            </td>
            <td>
                <div class="section-label">{{ __('payment.stay_details') }}</div>
                <div class="info-line"><strong>{{ $booking->campsite->name }}</strong></div>
                @if ($booking->campsite->address || $booking->campsite->district || $booking->campsite->state)
                    <div class="info-line">
                        {{ collect([$booking->campsite->address, $booking->campsite->district, $booking->campsite->state])->filter()->implode(', ') }}
                    </div>
                @endif
                <div class="info-line">{{ __('nav.camp_lots') }}: <strong>{{ $booking->lot->name ?: $booking->lot->code }} ({{ $booking->lot->code }})</strong></div>
                <div class="info-line">{{ __('booking.check_in') }}: {{ $booking->check_in->format('d M Y') }} · {{ __('booking.check_out') }}: {{ $booking->check_out->format('d M Y') }}</div>
                <div class="info-line">{{ __('booking.nights') }}: {{ $booking->nights }} · {{ __('booking.guests') }}: {{ $booking->guests }}</div>
            </td>
        </tr>
    </table>

    @php
        $billCode = $payment?->bill_code ?? $booking->toyyibpay_bill_code;
        $txRef = $payment?->reference ?? $booking->toyyibpay_refno;
        $paidAt = $payment?->paid_at ?? $booking->updated_at ?? $booking->created_at;
        $method = $billCode || $txRef ? 'ToyyibPay' : __('payment.method_manual');
    @endphp

    <table class="meta-bar">
        <tr>
            <td>
                <span class="meta-key">{{ __('payment.method') }}</span>
                <span class="meta-val">{{ $method }}</span>
            </td>
            <td>
                <span class="meta-key">{{ __('payment.paid_on') }}</span>
                <span class="meta-val">{{ $paidAt?->format('d M Y, H:i') }}</span>
            </td>
            @if ($billCode)
                <td>
                    <span class="meta-key">{{ __('payment.bill_code') }}</span>
                    <span class="meta-val">{{ $billCode }}</span>
                </td>
            @endif
            @if ($txRef)
                <td>
                    <span class="meta-key">{{ __('admin.reference') }}</span>
                    <span class="meta-val">{{ $txRef }}</span>
                </td>
            @endif
            <td>
                <span class="meta-key">{{ __('payment.issued_on') }}</span>
                <span class="meta-val">{{ now()->format('d M Y') }}</span>
            </td>
        </tr>
    </table>

    <table class="items-table">
        <thead>
            <tr>
                <th>{{ __('payment.item') }}</th>
                <th class="num">{{ __('payment.amount') }}</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>
                    {{ $booking->lot->name ?: $booking->lot->code }} ({{ $booking->lot->code }}) —
                    {{ $booking->nights }} {{ __('booking.nights') }} × RM{{ number_format((float) $booking->subtotal / max(1, $booking->nights), 2) }}
                </td>
                <td class="num">RM{{ number_format((float) $booking->subtotal, 2) }}</td>
            </tr>
            @if ((float) $booking->deposit > 0)
                <tr>
                    <td>{{ __('booking.deposit') }}</td>
                    <td class="num">RM{{ number_format((float) $booking->deposit, 2) }}</td>
                </tr>
            @endif
            @if ((float) $booking->fees > 0)
                <tr>
                    <td>{{ __('booking.fees') }}</td>
                    <td class="num">RM{{ number_format((float) $booking->fees, 2) }}</td>
                </tr>
            @endif
            <tr class="total-row">
                <td>{{ __('booking.total') }}</td>
                <td class="num">RM{{ number_format((float) $booking->total, 2) }}</td>
            </tr>
            @if ($booking->balanceDue() > 0)
                <tr>
                    <td><strong>{{ __('payment.total_paid') }}</strong></td>
                    <td class="num"><strong>RM{{ number_format($booking->paidAmount(), 2) }}</strong></td>
                </tr>
                <tr>
                    <td><strong>{{ __('booking.balance_due') }}</strong></td>
                    <td class="num"><strong>RM{{ number_format($booking->balanceDue(), 2) }}</strong></td>
                </tr>
            @endif
        </tbody>
    </table>

    @if ($booking->notes)
        <div class="notes-box">
            <strong>{{ __('owner.notes') }}:</strong> {{ $booking->notes }}
        </div>
    @endif

    <div class="footer">
        {{ __('payment.receipt_footer') }}
    </div>
</body>
</html>
