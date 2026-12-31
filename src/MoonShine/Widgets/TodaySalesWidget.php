<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShinePos\MoonShine\Widgets;

use Illuminate\Support\Carbon;
use MoonShine\Contracts\UI\ComponentContract;
use MoonShine\UI\Components\ActionButton;
use MoonShine\UI\Components\FlexibleRender;
use MoonShine\UI\Components\Layout\Box;
use MoonShine\UI\Components\Layout\Column;
use MoonShine\UI\Components\Layout\Flex;
use MoonShine\UI\Components\Layout\Grid;
use MoonShine\UI\Components\Table\TableBuilder;
use MoonShine\UI\Fields\Text;
use SchilinskiAlexander\MoonShineAnalytics\Contracts\DashboardWidget;
use SchilinskiAlexander\MoonShinePos\Models\Sale;
use SchilinskiAlexander\MoonShinePos\MoonShine\Resources\SaleResource;
use SchilinskiAlexander\MoonShineShop\Support\Price;

/**
 * Verkäufe am Stand heute auf der Übersicht (moonshine-analytics), mit Direktzugang zur Kasse.
 */
final class TodaySalesWidget implements DashboardWidget
{
    public function position(): int
    {
        return 5;
    }

    /**
     * @return list<ComponentContract>
     */
    public function components(): array
    {
        $t = static fn (string $key, array $replace = []): string => (string) __('moonshine-pos::pos.'.$key, $replace);

        $today = Sale::query()->where('created_at', '>=', Carbon::today());
        $count = (clone $today)->count();
        $sum = (int) (clone $today)->sum('total');
        $unsent = (clone $today)->whereNull('sent_at')->count();

        $recent = Sale::query()->latest()->limit(5)->get();

        $rows = $recent->map(static fn (Sale $sale): array => [
            'customer' => '<a class="text-primary underline" href="'.e(route('moonshine-pos.sale', $sale)).'">'.e($sale->customerName()).'</a>',
            'time' => e($sale->created_at->isToday() ? $sale->created_at->format('H:i') : $sale->created_at->format('d.m. H:i')),
            'payment' => e($sale->paymentTitle()),
            'total' => e(Price::format($sale->total))
                .($sale->sent_at === null ? ' <span class="badge badge-error">'.e($t('not_sent')).'</span>' : ''),
        ])->all();

        $summary = '<p class="text-md"><strong>'.e(Price::format($sum)).'</strong> · '
            .e(trans_choice('moonshine-pos::pos.widget.sales_count', $count, ['count' => $count]))
            .($unsent > 0 ? ' · <span class="badge badge-error">'.e($t('widget.unsent_count', ['count' => $unsent])).'</span>' : '')
            .'</p>';

        return [
            Grid::make([
                Column::make([
                    Box::make($t('widget.title'), [
                        FlexibleRender::make($summary),
                        $rows === []
                            ? FlexibleRender::make('<p>'.e($t('widget.none')).'</p>')
                            : TableBuilder::make([
                                Text::make($t('fields.customer'), 'customer')->unescape(),
                                Text::make($t('fields.date'), 'time')->unescape(),
                                Text::make($t('fields.payment'), 'payment')->unescape(),
                                Text::make($t('fields.total'), 'total')->unescape(),
                            ], $rows)->simple()->preview(),
                        Flex::make([
                            ActionButton::make($t('open_pos'), route('moonshine-pos.index'))->icon('calculator')->primary(),
                            ActionButton::make($t('sales'), app(SaleResource::class)->getIndexPageUrl())->icon('clipboard-document-list'),
                        ])->justifyAlign('start')->itemsAlign('center'),
                    ]),
                ]),
            ]),
        ];
    }
}
