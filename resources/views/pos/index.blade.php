@extends('moonshine-pos::pos.layout')

@php
    /** @var \Illuminate\Support\Collection<int, array<string, mixed>> $batches */
    /** @var array<string, string> $paymentMethods */
    /** @var \Illuminate\Support\Collection<int, \SchilinskiAlexander\MoonShinePos\Models\Sale> $recent */
    use SchilinskiAlexander\MoonShineShop\Support\Price;

    $paymentIcon = static fn (string $id): string => match (true) {
        str_contains($id, 'cash') => 'cash',
        str_contains($id, 'card') => 'card',
        str_contains($id, 'transfer') => 'bank',
        default => 'wallet',
    };
@endphp

@section('body_class', 'has-bar')

@section('content')
    <form id="pos-form" novalidate autocomplete="off">
        <div id="errors"></div>

        <section class="section" aria-labelledby="customer-title">
            <h2 class="section-title" id="customer-title">{{ __('moonshine-pos::pos.customer') }}</h2>
            <div class="panel">
                <label class="field">
                    <span class="label">{{ __('moonshine-pos::pos.email') }}</span>
                    <input type="email" name="email" required maxlength="190" inputmode="email" autocapitalize="off" spellcheck="false" enterkeyhint="next" aria-describedby="email-hint">
                    <small class="hint" id="email-hint">{{ __('moonshine-pos::pos.email_hint') }}</small>
                </label>
                <div class="grid-2">
                    <label class="field">
                        <span class="label">{{ __('moonshine-pos::pos.first_name') }} <em>{{ __('moonshine-pos::pos.optional') }}</em></span>
                        <input type="text" name="first_name" maxlength="100" autocapitalize="words" enterkeyhint="next">
                    </label>
                    <label class="field">
                        <span class="label">{{ __('moonshine-pos::pos.last_name') }} <em>{{ __('moonshine-pos::pos.optional') }}</em></span>
                        <input type="text" name="last_name" maxlength="100" autocapitalize="words" enterkeyhint="done">
                    </label>
                </div>
            </div>
        </section>

        <section class="section" aria-labelledby="payment-title">
            <h2 class="section-title" id="payment-title">{{ __('moonshine-pos::pos.payment') }}</h2>
            <div class="payments" role="radiogroup" aria-labelledby="payment-title">
                @foreach ($paymentMethods as $id => $label)
                    <input type="radio" name="payment_method" id="pm-{{ $id }}" value="{{ $id }}" @checked($loop->first)>
                    <label for="pm-{{ $id }}">
                        @include('moonshine-pos::pos.icon', ['name' => $paymentIcon($id)])
                        <span>{{ $label }}</span>
                    </label>
                @endforeach
            </div>
        </section>

        <section class="section" aria-labelledby="products-title">
            <h2 class="section-title" id="products-title">{{ __('moonshine-pos::pos.products') }}</h2>
            <div class="search">
                @include('moonshine-pos::pos.icon', ['name' => 'search'])
                <label class="sr-only" for="search">{{ __('moonshine-pos::pos.search') }}</label>
                <input type="search" id="search" placeholder="{{ __('moonshine-pos::pos.search') }}" enterkeyhint="search">
            </div>
            <div class="products" id="products"></div>
        </section>

        <section class="section" id="cart-section" aria-labelledby="cart-title" hidden>
            <h2 class="section-title" id="cart-title">
                {{ __('moonshine-pos::pos.selection') }}
                <span class="count" id="cart-count"></span>
            </h2>
            <div class="panel cart" id="cart" aria-live="polite"></div>
        </section>

        <section class="section">
            <details class="note">
                <summary>{{ __('moonshine-pos::pos.note') }}</summary>
                <textarea name="note" maxlength="1000" placeholder="{{ __('moonshine-pos::pos.note_placeholder') }}" aria-label="{{ __('moonshine-pos::pos.note') }}"></textarea>
            </details>
        </section>

        <div class="reset-row">
            <button type="button" class="btn btn-ghost" id="reset-btn">
                @include('moonshine-pos::pos.icon', ['name' => 'refresh'])
                {{ __('moonshine-pos::pos.reset') }}
            </button>
        </div>

        @if ($recent->isNotEmpty())
            <section class="section" aria-labelledby="recent-title">
                <h2 class="section-title" id="recent-title">{{ __('moonshine-pos::pos.recent') }}</h2>
                <ul class="panel recent">
                    @foreach ($recent as $sale)
                        <li>
                            <a href="{{ route('moonshine-pos.sale', $sale) }}">
                                <span class="who">
                                    <strong>{{ $sale->customerName() }}</strong>
                                    <small>{{ $sale->created_at->format('d.m. H:i') }} · {{ $sale->paymentTitle() }}</small>
                                </span>
                                <span class="amount">
                                    {{ Price::format($sale->total) }}
                                    @if ($sale->sent_at === null)
                                        <span class="badge empty">{{ __('moonshine-pos::pos.not_sent') }}</span>
                                    @endif
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
    </form>

    <div class="bar">
        <div class="bar-inner">
            <div class="total">
                <small id="bar-count">{{ __('moonshine-pos::pos.total') }}</small>
                <strong id="total">{{ Price::format(0) }}</strong>
            </div>
            <button type="button" class="btn btn-primary" id="preview-btn" disabled>
                {{ __('moonshine-pos::pos.preview') }}
            </button>
        </div>
    </div>

    <div class="sheet" id="sheet" hidden role="dialog" aria-modal="true" aria-labelledby="sheet-title">
        <div class="sheet-panel">
            <div class="sheet-grip" aria-hidden="true"></div>
            <div id="sheet-errors"></div>
            <div id="sheet-body"></div>
            <div class="actions">
                <button type="button" class="btn btn-secondary" id="back-btn">{{ __('moonshine-pos::pos.edit') }}</button>
                <button type="button" class="btn btn-primary" id="send-btn">{{ __('moonshine-pos::pos.send') }}</button>
            </div>
        </div>
    </div>

    @php
        $posData = [
            'batches' => $batches,
            'allowNegative' => $allowNegative,
            'lowStock' => (int) config('moonshine-inventory.low_stock_threshold', 5),
            'csrf' => csrf_token(),
            'urls' => [
                'preview' => route('moonshine-pos.preview'),
                'store' => route('moonshine-pos.store'),
            ],
            'texts' => __('moonshine-pos::pos.js'),
        ];
    @endphp
    {{-- Daten als JSON (wird nicht ausgeführt, daher CSP-unkritisch). --}}
    <script type="application/json" id="pos-data">{!! json_encode($posData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) !!}</script>
@endsection

@push('scripts')
    <script src="{{ route('moonshine-pos.asset', ['file' => 'pos.js', 'v' => $assetVersion]) }}" defer></script>
@endpush
