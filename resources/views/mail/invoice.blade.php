@php
    /** @var \SchilinskiAlexander\MoonShinePos\Models\Sale $sale */
    /** @var \SchilinskiAlexander\MoonShineShop\Models\Order $order */
    use SchilinskiAlexander\MoonShineShop\Support\Price;
@endphp
<!doctype html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('moonshine-pos::pos.mail.heading') }}</title>
</head>
<body style="margin:0;padding:0;background:#f5f3ef;font-family:Helvetica,Arial,sans-serif;color:#1f1d1a;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f5f3ef;padding:24px 12px;">
    <tr>
        <td align="center">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border-radius:8px;padding:28px;">
                <tr>
                    <td>
                        <p style="margin:0 0 4px;font-size:13px;color:#6b665e;">{{ $seller }}</p>
                        <h1 style="margin:0 0 20px;font-size:22px;line-height:1.3;">{{ __('moonshine-pos::pos.mail.heading') }}</h1>

                        <p style="margin:0 0 12px;font-size:15px;line-height:1.5;">{{ filled($sale->first_name) ? __('moonshine-pos::pos.mail.greeting', ['name' => $sale->first_name]) : __('moonshine-pos::pos.mail.greeting_anon') }}</p>
                        <p style="margin:0 0 20px;font-size:15px;line-height:1.5;">{{ __('moonshine-pos::pos.mail.text') }}</p>

                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;font-size:14px;">
                            @foreach ($order->lineItems as $item)
                                <tr>
                                    <td style="padding:8px 0;border-bottom:1px solid #ece8e1;">
                                        {{ $item->quantity }} × {{ $item->name }}
                                        @foreach ((array) $item->options as $label => $value)
                                            <br><span style="color:#6b665e;font-size:12px;">{{ $label }}: {{ $value }}</span>
                                        @endforeach
                                    </td>
                                    <td align="right" style="padding:8px 0;border-bottom:1px solid #ece8e1;white-space:nowrap;">{{ Price::format($item->total) }}</td>
                                </tr>
                            @endforeach
                            <tr>
                                <td style="padding:12px 0 0;font-weight:bold;">{{ __('moonshine-pos::pos.total') }}</td>
                                <td align="right" style="padding:12px 0 0;font-weight:bold;white-space:nowrap;">{{ Price::format($order->total) }}</td>
                            </tr>
                            <tr>
                                <td colspan="2" style="padding:4px 0 0;color:#6b665e;font-size:12px;">
                                    {{ __('moonshine-pos::pos.mail.paid_with', ['method' => $sale->paymentTitle()]) }}
                                </td>
                            </tr>
                        </table>

                        <p style="margin:24px 0 0;font-size:15px;line-height:1.5;">{{ __('moonshine-pos::pos.mail.closing') }}<br>{{ $seller }}</p>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
