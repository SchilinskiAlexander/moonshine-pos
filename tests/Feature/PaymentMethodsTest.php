<?php

declare(strict_types=1);

use SchilinskiAlexander\MoonShinePos\Support\PaymentMethods;

it('übersetzt die Zahlarten der Kasse', function (string $locale, string $label): void {
    expect(PaymentMethods::all($locale)['pos_cash'])->toBe($label);
})->with([['de', 'Bar'], ['en', 'Cash'], ['ru', 'Наличные']]);

it('bevorzugt Bezeichnungen aus der Konfiguration und zeigt unbekannte Kennungen unverändert', function (): void {
    config(['moonshine-pos.payment_methods.pos_cash' => 'Barzahlung']);

    expect(PaymentMethods::label('pos_cash'))->toBe('Barzahlung')
        ->and(PaymentMethods::label('pos_voucher'))->toBe('pos_voucher');
});
