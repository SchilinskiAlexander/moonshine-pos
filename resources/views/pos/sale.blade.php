@extends('moonshine-pos::pos.layout')

@php
    /** @var \SchilinskiAlexander\MoonShinePos\Models\Sale $sale */
    use SchilinskiAlexander\MoonShineShop\Support\Price;
    $sent = $sale->sent_at !== null;
@endphp

@section('title', __('moonshine-pos::pos.sale_title'))

@section('content')
    @if (session('status'))
        <div class="alert {{ $sent ? 'alert-success' : 'alert-warning' }}" role="status">{{ session('status') }}</div>
    @endif

    <div class="result {{ $sent ? 'is-sent' : 'is-failed' }}">
        <div class="result-icon">
            @include('moonshine-pos::pos.icon', ['name' => $sent ? 'check' : 'alert'])
        </div>
        @if ($sent)
            <h2>{{ __('moonshine-pos::pos.sent_title') }}</h2>
            <p class="result-to">{{ __('moonshine-pos::pos.sent_to', ['email' => $sale->email]) }}</p>
        @else
            <h2>{{ __('moonshine-pos::pos.not_sent_title') }}</h2>
            <p class="result-to">{{ __('moonshine-pos::pos.not_sent_text', ['email' => $sale->email]) }}</p>
            @if ($sale->send_error)
                <p class="result-error">{{ $sale->send_error }}</p>
            @endif
        @endif
    </div>

    <div class="panel receipt">
        <dl class="receipt-meta">
            <div><dt>{{ __('moonshine-pos::pos.fields.invoice') }}</dt><dd>{{ $sale->invoice->number ?? '–' }}</dd></div>
            <div><dt>{{ __('moonshine-pos::pos.fields.payment') }}</dt><dd>{{ $sale->paymentTitle() }}</dd></div>
            @if ($sale->hasName())
                <div><dt>{{ __('moonshine-pos::pos.fields.customer') }}</dt><dd>{{ $sale->customerName() }}</dd></div>
            @endif
        </dl>

        <table class="summary">
            <tbody>
                @foreach ($sale->order->lineItems ?? [] as $item)
                    <tr>
                        <td>
                            <span class="line-name">{{ $item->quantity }} × {{ $item->name }}</span>
                            @foreach ((array) $item->options as $label => $value)
                                <span class="meta">{{ $label }}: {{ $value }}</span>
                            @endforeach
                        </td>
                        <td>{{ Price::format($item->total) }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr class="grand"><td>{{ __('moonshine-pos::pos.total') }}</td><td>{{ Price::format($sale->total) }}</td></tr>
            </tfoot>
        </table>
    </div>

    <div class="stack">
        <a class="btn btn-primary btn-block btn-lg" href="{{ route('moonshine-pos.index') }}">{{ __('moonshine-pos::pos.new_sale') }}</a>

        <div class="stack-2">
            <form method="post" action="{{ route('moonshine-pos.resend', $sale) }}">
                @csrf
                <button type="submit" class="btn btn-secondary btn-block">
                    @include('moonshine-pos::pos.icon', ['name' => 'send'])
                    {{ $sent ? __('moonshine-pos::pos.resend') : __('moonshine-pos::pos.retry') }}
                </button>
            </form>

            @if ($sale->invoice && Route::has('invoices.admin.download'))
                <a class="btn btn-secondary btn-block" href="{{ route('invoices.admin.download', $sale->invoice) }}" target="_blank" rel="noopener">
                    @include('moonshine-pos::pos.icon', ['name' => 'file'])
                    {{ __('moonshine-pos::pos.open_pdf') }}
                </a>
            @endif
        </div>
    </div>
@endsection
