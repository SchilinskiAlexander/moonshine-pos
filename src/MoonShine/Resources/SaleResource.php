<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShinePos\MoonShine\Resources;

use Illuminate\Contracts\Database\Eloquent\Builder;
use MoonShine\Laravel\Fields\Relationships\BelongsTo;
use MoonShine\Laravel\Resources\ModelResource;
use MoonShine\MenuManager\Attributes\Group;
use MoonShine\MenuManager\Attributes\Order;
use MoonShine\Support\Attributes\Icon;
use MoonShine\Support\Enums\Color;
use MoonShine\Support\ListOf;
use MoonShine\UI\Fields\Date;
use MoonShine\UI\Fields\Text;
use SchilinskiAlexander\MoonShinePos\Models\Sale;
use SchilinskiAlexander\MoonShinePos\MoonShine\Resources\Pages\SaleIndexPage;
use SchilinskiAlexander\MoonShineShop\Models\Order as ShopOrder;
use SchilinskiAlexander\MoonShineShop\MoonShine\Resources\Order\OrderResource;
use SchilinskiAlexander\MoonShineShop\Support\Price;

/**
 * Verkäufe am Stand (nur lesend). Oben „Kasse öffnen“, je Zeile Verkauf öffnen.
 *
 * @extends ModelResource<Sale>
 */
#[Group('moonshine-pos::pos.menu', 'calculator', translatable: true)]
#[Order(5)]
#[Icon('device-phone-mobile')]
class SaleResource extends ModelResource
{
    protected string $model = Sale::class;

    protected string $column = 'email';

    protected array $with = ['order', 'invoice'];

    public function getTitle(): string
    {
        return (string) __('moonshine-pos::pos.sales');
    }

    protected function pages(): array
    {
        return [SaleIndexPage::class];
    }

    protected function activeActions(): ListOf
    {
        return parent::activeActions()->empty();
    }

    protected function modifyQueryBuilder(Builder $builder): Builder
    {
        return $builder->orderByDesc('id');
    }

    protected function search(): array
    {
        return ['first_name', 'last_name', 'email'];
    }

    protected function indexFields(): iterable
    {
        $t = static fn (string $key): string => (string) __('moonshine-pos::pos.fields.'.$key);

        return [
            Date::make($t('date'), 'created_at')->format('d.m.Y H:i')->sortable(),
            Text::make($t('customer'), 'last_name', static fn (Sale $sale): string => $sale->customerName()),
            Text::make($t('email'), 'email'),
            Text::make($t('total'), 'total', static fn (Sale $sale): string => Price::format($sale->total)),
            Text::make($t('payment'), 'payment_method', static fn (Sale $sale): string => $sale->paymentTitle()),
            BelongsTo::make($t('order'), 'order', static fn (ShopOrder $order): string => (string) $order->number, resource: OrderResource::class),
            Text::make($t('invoice'), 'invoice_id', static fn (Sale $sale): string => (string) ($sale->invoice->number ?? '–')),
            Text::make($t('sent'), 'sent_at', static fn (Sale $sale): string => $sale->sent_at?->format('d.m.Y H:i') ?? (string) __('moonshine-pos::pos.not_sent'))
                ->badge(static fn (mixed $value, Text $field): string => ($field->getData()?->getOriginal()?->sent_at !== null ? Color::GREEN : Color::RED)->value),
        ];
    }

    protected function formFields(): iterable
    {
        return [];
    }
}
