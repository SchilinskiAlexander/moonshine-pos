<?php

declare(strict_types=1);

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use MoonShine\Laravel\Models\MoonshineUser;
use SchilinskiAlexander\MoonShineInventory\Models\Batch;
use SchilinskiAlexander\MoonShineInvoices\Models\Invoice;
use SchilinskiAlexander\MoonShinePos\Mail\PosInvoiceMail;
use SchilinskiAlexander\MoonShinePos\Models\Sale;
use SchilinskiAlexander\MoonShineShop\Enums\OrderStatus;
use SchilinskiAlexander\MoonShineShop\Models\Order;
use SchilinskiAlexander\MoonShineShop\Models\Product;

beforeEach(function (): void {
    Storage::fake('local');
    Mail::fake();
    config(['moonshine-pos.create_customers' => false]);
    $product = Product::factory()->create(['name' => ['de' => 'Tasche'], 'price' => 1500]);
    $this->batch = Batch::query()->create(['product_id' => $product->id, 'unit' => 'Stück', 'quantity' => 3, 'is_active' => true]);
    $this->admin = MoonshineUser::query()->create([
        'name' => 'Admin', 'email' => 'admin@example.com', 'password' => bcrypt('secret'), 'moonshine_user_role_id' => 1,
    ]);
});

function saleData(Batch $batch, int $quantity = 2): array
{
    return [
        'first_name' => 'Eva', 'last_name' => 'Muster', 'email' => 'Eva@Example.test', 'payment_method' => 'pos_cash',
        'lines' => [['batch_id' => $batch->id, 'quantity' => $quantity]],
    ];
}

it('ist nur für angemeldete Admins erreichbar', function (): void {
    $this->get(route('moonshine-pos.index'))->assertRedirect();
    $this->post(route('moonshine-pos.store'), saleData($this->batch))->assertRedirect();

    expect(Sale::query()->count())->toBe(0);
});

it('zeigt die Kasse und die Vorschau', function (): void {
    $this->actingAs($this->admin, 'moonshine');

    $this->get(route('moonshine-pos.index'))->assertOk()->assertSee('Tasche');
    $this->postJson(route('moonshine-pos.preview'), saleData($this->batch))->assertOk()->assertJsonPath('customer', 'Eva Muster')->assertJsonPath('lines.0.quantity', 2);

    expect(Order::query()->count())->toBe(0);
});

it('verkauft mit Bestellung, Lagerbuchung, Rechnung und Mail', function (): void {
    $this->actingAs($this->admin, 'moonshine')->postJson(route('moonshine-pos.store'), saleData($this->batch))->assertOk();

    $sale = Sale::query()->sole();
    expect($sale->total)->toBe(3000)
        ->and($sale->email)->toBe('eva@example.test')
        ->and($sale->sent_at)->not->toBeNull()
        ->and(Order::query()->sole()->status)->toBe(OrderStatus::Completed)
        ->and(Invoice::query()->count())->toBe(1)
        ->and($this->batch->fresh()->quantity)->toBe(1);
    Mail::assertSent(PosInvoiceMail::class, fn (PosInvoiceMail $mail): bool => $mail->hasTo('eva@example.test'));

    $this->get(route('moonshine-pos.sale', $sale))->assertOk();
});

it('verkauft nicht mehr als vorhanden', function (): void {
    $this->actingAs($this->admin, 'moonshine')->postJson(route('moonshine-pos.store'), saleData($this->batch, 4))->assertJsonValidationErrors('lines');

    expect(Order::query()->count())->toBe(0)->and($this->batch->fresh()->quantity)->toBe(3);
});

it('hat für jede deutsche Übersetzung eine englische', function (): void {
    $keys = static fn (string $locale): array => array_keys(Arr::dot(require __DIR__."/../../lang/{$locale}/pos.php"));

    expect($keys('en'))->toBe($keys('de'));
});
