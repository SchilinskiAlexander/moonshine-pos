<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShinePos\Support;

/**
 * Zahlarten der Kasse mit Bezeichnung aus der Konfiguration oder den Übersetzungen.
 */
final class PaymentMethods
{
    /**
     * @return array<string, string>
     */
    public static function all(?string $locale = null): array
    {
        $labels = [];

        foreach (array_keys((array) config('moonshine-pos.payment_methods', [])) as $method) {
            $labels[(string) $method] = self::label((string) $method, $locale);
        }

        return $labels;
    }

    public static function label(string $method, ?string $locale = null): string
    {
        $configured = config('moonshine-pos.payment_methods.'.$method);

        if (\is_string($configured) && $configured !== '') {
            return $configured;
        }

        $key = 'moonshine-pos::pos.methods.'.$method;
        $label = __($key, [], $locale);

        return \is_string($label) && $label !== $key ? $label : $method;
    }
}
