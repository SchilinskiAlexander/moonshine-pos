<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShinePos\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use SchilinskiAlexander\MoonShineInventory\Exceptions\InsufficientStock;
use SchilinskiAlexander\MoonShineInventory\Models\Batch;
use SchilinskiAlexander\MoonShineInventory\StockService;
use SchilinskiAlexander\MoonShineInvoices\InvoiceService;
use SchilinskiAlexander\MoonShinePos\Mail\PosInvoiceMail;
use SchilinskiAlexander\MoonShinePos\Models\Sale;
use SchilinskiAlexander\MoonShineShop\Enums\NoteAuthorType;
use SchilinskiAlexander\MoonShineShop\Enums\OrderStatus;
use SchilinskiAlexander\MoonShineShop\Enums\PaymentStatus;
use SchilinskiAlexander\MoonShineShop\Events\OrderPlaced;
use SchilinskiAlexander\MoonShineShop\Models\Order;
use SchilinskiAlexander\MoonShineShop\Models\OrderItem;
use SchilinskiAlexander\MoonShineShop\Models\TaxClass;
use SchilinskiAlexander\MoonShineShop\Support\Sequence;
use SchilinskiAlexander\MoonShineShop\Support\ShopConfig;

/**
 * Verkauf am Stand: berechnet Positionen und Steuer, legt Bestellung,
 * Lagerbuchung und Rechnung in einer Transaktion an und verschickt die
 * Rechnung sofort (ohne Queue, damit am Stand sichtbar ist, ob sie raus ist).
 */
final class PosCheckout
{
    /** @var array<int, TaxClass|null> */
    private array $taxClasses = [];

    public function __construct(
        private readonly StockService $stock,
        private readonly InvoiceService $invoices,
    ) {}

    /**
     * Berechnung für Vorschau und Verkauf.
     *
     * @param  list<array{batch_id: int, quantity: int}>  $lines
     * @return array{lines: list<array{batch: Batch, name: string, variant: string|null, quantity: int, unit: string, unit_price: int, total: int, tax_rate: int, tax_amount: int}>, total: int, tax_total: int, taxes: array<int, int>}
     *
     * @throws ValidationException
     */
    public function calculate(array $lines): array
    {
        // Gleiche Charge mehrfach gewählt: zusammenfassen.
        $quantities = [];

        foreach ($lines as $line) {
            $quantities[$line['batch_id']] = ($quantities[$line['batch_id']] ?? 0) + $line['quantity'];
        }

        $batches = Batch::query()->with('product')->whereIn('id', array_keys($quantities))->get()->keyBy('id');
        $result = [];
        $errors = [];

        foreach ($quantities as $batchId => $quantity) {
            $batch = $batches->get($batchId);

            if ($batch === null || ! $batch->is_active || $batch->product === null) {
                $errors[] = (string) __('moonshine-pos::pos.errors.unavailable');

                continue;
            }

            try {
                $this->stock->ensureAvailable($batch, $quantity);
            } catch (InsufficientStock $e) {
                $errors[] = $e->getMessage();
            }

            $unitPrice = $batch->effectivePrice();
            $total = $unitPrice * $quantity;
            $rate = $this->taxRate($batch);

            $result[] = [
                'batch' => $batch,
                'name' => (string) $batch->product->name,
                'variant' => $batch->variant,
                'quantity' => $quantity,
                'unit' => $batch->unit,
                'unit_price' => $unitPrice,
                'total' => $total,
                'tax_rate' => $rate,
                'tax_amount' => $rate > 0 ? (int) round($total * $rate / (10_000 + $rate)) : 0,
            ];
        }

        if ($errors !== []) {
            throw ValidationException::withMessages(['lines' => $errors]);
        }

        $taxes = [];

        foreach ($result as $line) {
            // 0 % (z. B. Kleinunternehmer) erscheint nicht als „enthaltene MwSt.“.
            if ($line['tax_rate'] > 0) {
                $taxes[$line['tax_rate']] = ($taxes[$line['tax_rate']] ?? 0) + $line['tax_amount'];
            }
        }

        return [
            'lines' => $result,
            'total' => array_sum(array_column($result, 'total')),
            'tax_total' => array_sum($taxes),
            'taxes' => $taxes,
        ];
    }

    /**
     * @param  array{first_name: string, last_name: string, email: string, payment_method: string, note?: string|null, lines: list<array{batch_id: int, quantity: int}>}  $data
     *
     * @throws ValidationException
     */
    public function checkout(array $data, ?int $adminId = null): Sale
    {
        $sale = DB::transaction(function () use ($data, $adminId): Sale {
            // Erst sperren, dann rechnen: zwei Handys verkaufen nicht dasselbe Stück.
            Batch::query()->whereIn('id', array_column($data['lines'], 'batch_id'))->lockForUpdate()->get();
            $calculation = $this->calculate($data['lines']);

            $method = $data['payment_method'];
            $methodTitle = (string) config('moonshine-pos.payment_methods.'.$method, $method);
            $email = mb_strtolower(trim($data['email']));
            $billing = [
                'first_name' => trim($data['first_name']),
                'last_name' => trim($data['last_name']),
                'email' => $email,
                'country' => self::country(),
            ];

            /** @var Order $order */
            $order = Order::query()->create([
                'number' => $this->nextOrderNumber(),
                'user_id' => $this->customerId($billing),
                'status' => OrderStatus::Pending,
                'payment_status' => PaymentStatus::Unpaid,
                'email' => $email,
                'billing' => $billing,
                'billing_country' => $billing['country'],
                'currency' => ShopConfig::currency(),
                'subtotal' => $calculation['total'],
                'discount_total' => 0,
                'tax_total' => $calculation['tax_total'],
                'total' => $calculation['total'],
                'prices_include_tax' => true,
                'payment_method' => $method,
                'payment_method_title' => $methodTitle,
                'customer_note' => filled($data['note'] ?? null) ? $data['note'] : null,
                'locale' => 'de',
            ]);

            foreach ($calculation['lines'] as $line) {
                $batch = $line['batch'];

                /** @var OrderItem $item */
                $item = $order->items()->create([
                    'product_id' => $batch->product_id,
                    'name' => $line['name'],
                    'sku' => $batch->product?->sku,
                    'quantity' => $line['quantity'],
                    'unit_price' => $line['unit_price'],
                    'subtotal' => $line['total'],
                    'discount' => 0,
                    'tax_rate' => $line['tax_rate'],
                    'tax_amount' => $line['tax_amount'],
                    'total' => $line['total'],
                    'options' => array_filter([
                        (string) __('moonshine-pos::pos.variant') => $batch->variant,
                        (string) __('moonshine-pos::pos.batch') => $batch->batch_number,
                    ]) ?: null,
                ]);

                $this->stock->sell($batch, $line['quantity'], $order, $item);
                $batch->product?->increment('sales_count', $line['quantity']);
            }

            $order->addNote(
                (string) __('moonshine-pos::pos.order_note', ['method' => $methodTitle]),
                $adminId !== null ? NoteAuthorType::Admin : NoteAuthorType::System,
                $adminId,
            );

            event(new OrderPlaced($order));

            // Bezahlt: Status „In Bearbeitung“, moonshine-invoices erstellt dabei die Rechnung.
            $order->markPaid($method, null, $methodTitle);

            if (config('moonshine-pos.complete_orders', true)) {
                $order->transitionTo(OrderStatus::Completed);
            }

            $invoice = $this->invoices->createForOrder($order);

            /** @var Sale */
            return Sale::query()->create([
                'order_id' => $order->id,
                'invoice_id' => $invoice->id,
                'admin_id' => $adminId,
                'payment_method' => $method,
                'first_name' => $billing['first_name'],
                'last_name' => $billing['last_name'],
                'email' => $email,
                'total' => $calculation['total'],
            ]);
        });

        $this->send($sale);

        return $sale;
    }

    /**
     * Verschickt die Rechnung an den Kunden. Fehler werden am Verkauf vermerkt
     * (erneut senden über die Verkaufsliste), der Verkauf bleibt bestehen.
     */
    public function send(Sale $sale): bool
    {
        $sale->loadMissing('invoice', 'order');

        try {
            $mail = Mail::to($sale->email, $sale->hasName() ? $sale->customerName() : null);
            $bcc = config('moonshine-pos.bcc');

            if (\is_string($bcc) && $bcc !== '') {
                $mail->bcc($bcc);
            }

            $mail->send(new PosInvoiceMail($sale));

            $sale->forceFill(['sent_at' => now(), 'send_error' => null])->save();
            $sale->invoice?->forceFill(['sent_at' => now()])->save();

            return true;
        } catch (\Throwable $e) {
            Log::warning('POS-Rechnung konnte nicht gesendet werden.', ['sale_id' => $sale->id, 'exception' => $e]);
            $sale->forceFill(['send_error' => Str::limit($e->getMessage(), 250)])->save();

            return false;
        }
    }

    private function taxRate(Batch $batch): int
    {
        // Kleinunternehmer (§ 19 UStG): keine Umsatzsteuer.
        if (ShopConfig::smallBusiness()) {
            return 0;
        }

        $key = $batch->product->tax_class_id ?? 0;

        if (! \array_key_exists($key, $this->taxClasses)) {
            $this->taxClasses[$key] = ($batch->product?->tax_class_id !== null
                ? TaxClass::query()->with('rates')->find($batch->product->tax_class_id)
                : null) ?? TaxClass::query()->with('rates')->where('is_default', true)->first();
        }

        return $this->taxClasses[$key]?->rateFor(self::country())->rate ?? 0;
    }

    /**
     * Kundenkonto per E-Mail zuordnen oder anlegen (für CRM), sonst Gastbestellung.
     *
     * @param  array{first_name: string, last_name: string, email: string, country: string}  $billing
     */
    private function customerId(array $billing): ?int
    {
        if (! config('moonshine-pos.create_customers', true)) {
            return null;
        }

        $model = ShopConfig::userModel();

        if (! class_exists($model) || ! is_subclass_of($model, Model::class)) {
            return null;
        }

        /** @var Model|null $user */
        $user = $model::query()->where('email', $billing['email'])->first();

        // Die Adresse liest der Shop aus der letzten Bestellung (CustomerBilling).
        if ($user === null) {
            $user = new $model;
            $user->forceFill([
                'name' => trim($billing['first_name'].' '.$billing['last_name']) ?: Str::before($billing['email'], '@'),
                'email' => $billing['email'],
                'password' => Str::password(32),
            ])->save();
        }

        return (int) $user->getKey();
    }

    private static function country(): string
    {
        return strtoupper((string) config('moonshine-shop.tax.base_country', 'DE'));
    }

    private function nextOrderNumber(): string
    {
        $number = Sequence::next('order_number', (int) config('moonshine-shop.order_number.start', 1));

        return config('moonshine-shop.order_number.prefix', '').$number;
    }
}
