<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShinePos\MoonShine\Resources\Pages;

use MoonShine\Contracts\UI\ActionButtonContract;
use MoonShine\Laravel\Pages\Crud\IndexPage;
use MoonShine\Support\ListOf;
use MoonShine\UI\Components\ActionButton;
use SchilinskiAlexander\MoonShinePos\Models\Sale;
use SchilinskiAlexander\MoonShinePos\MoonShine\Resources\SaleResource;

/**
 * @extends IndexPage<SaleResource>
 */
class SaleIndexPage extends IndexPage
{
    /**
     * @return ListOf<ActionButtonContract>
     */
    protected function topLeftButtons(): ListOf
    {
        return new ListOf(ActionButtonContract::class, [
            ActionButton::make((string) __('moonshine-pos::pos.open_pos'), route('moonshine-pos.index'))
                ->primary()
                ->icon('device-phone-mobile'),
        ]);
    }

    /**
     * @return ListOf<ActionButtonContract>
     */
    protected function buttons(): ListOf
    {
        return new ListOf(ActionButtonContract::class, [
            ActionButton::make('', static fn (mixed $sale): string => $sale instanceof Sale ? route('moonshine-pos.sale', $sale) : '#')
                ->icon('eye')
                ->customAttributes(['title' => (string) __('moonshine-pos::pos.sale_title')]),
        ]);
    }
}
