<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShinePos\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use SchilinskiAlexander\MoonShineInventory\Models\Batch;
use SchilinskiAlexander\MoonShinePos\Models\Sale;
use SchilinskiAlexander\MoonShinePos\Support\PaymentMethods;
use SchilinskiAlexander\MoonShinePos\Support\PosCheckout;
use SchilinskiAlexander\MoonShineShop\Support\Price;

/**
 * Kasse für den Verkauf am Stand (Handy): Formular, Vorschau, Verkauf, Ergebnis.
 */
final class PosController extends Controller
{
    public function __construct(private readonly PosCheckout $checkout) {}

    public function index(): View
    {
        $batches = Batch::query()
            ->with('product')
            ->where('is_active', true)
            ->whereHas('product')
            ->orderBy('product_id')
            ->orderBy('id')
            ->get()
            ->map(static fn (Batch $batch): array => [
                'id' => $batch->id,
                'name' => (string) $batch->product?->name,
                'sku' => (string) $batch->product?->sku,
                'variant' => $batch->variant,
                'batch' => $batch->batch_number,
                'unit' => $batch->unit,
                'price' => $batch->effectivePrice(),
                'price_label' => Price::format($batch->effectivePrice()),
                'stock' => $batch->quantity,
            ])
            ->values();

        return view('moonshine-pos::pos.index', [
            'batches' => $batches,
            'paymentMethods' => PaymentMethods::all(),
            'allowNegative' => (bool) config('moonshine-inventory.allow_negative', false),
            'recent' => Sale::query()->latest('id')->limit(5)->get(),
        ]);
    }

    public function preview(Request $request): JsonResponse
    {
        $data = $this->validated($request);
        $calculation = $this->checkout->calculate($data['lines']);

        return response()->json([
            'lines' => array_map(static fn (array $line): array => [
                'name' => $line['name'],
                'variant' => $line['variant'],
                'batch' => $line['batch']->batch_number,
                'quantity' => $line['quantity'],
                'unit' => $line['unit'],
                'unit_price' => Price::format($line['unit_price']),
                'total' => Price::format($line['total']),
            ], $calculation['lines']),
            'total' => Price::format($calculation['total']),
            'taxes' => array_map(
                static fn (int $rate, int $amount): array => ['rate' => Price::percent($rate), 'amount' => Price::format($amount)],
                array_keys($calculation['taxes']),
                $calculation['taxes'],
            ),
            'small_business' => (bool) config('moonshine-invoices.seller.small_business', false),
            'customer' => trim($data['first_name'].' '.$data['last_name']),
            'email' => $data['email'],
            'payment' => PaymentMethods::label((string) $data['payment_method']),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $sale = $this->checkout->checkout($this->validated($request), auth('moonshine')->id());

        return response()->json([
            'redirect' => route('moonshine-pos.sale', $sale),
        ]);
    }

    public function sale(Sale $sale): View
    {
        $sale->load('order.lineItems', 'invoice');

        return view('moonshine-pos::pos.sale', ['sale' => $sale]);
    }

    public function resend(Sale $sale): RedirectResponse
    {
        $sent = $this->checkout->send($sale);

        return redirect()
            ->route('moonshine-pos.sale', $sale)
            ->with('status', __($sent ? 'moonshine-pos::pos.sent_again' : 'moonshine-pos::pos.send_failed'));
    }

    /**
     * @return array{first_name: string, last_name: string, email: string, payment_method: string, note: string|null, lines: list<array{batch_id: int, quantity: int}>}
     */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'first_name' => ['nullable', 'string', 'max:100'],
            'last_name' => ['nullable', 'string', 'max:100'],
            'email' => ['required', 'email:rfc', 'max:190'],
            'payment_method' => ['required', Rule::in(array_keys((array) config('moonshine-pos.payment_methods', [])))],
            'note' => ['nullable', 'string', 'max:1000'],
            'lines' => ['required', 'array', 'min:1', 'max:50'],
            'lines.*.batch_id' => ['required', 'integer'],
            'lines.*.quantity' => ['required', 'integer', 'min:1', 'max:9999'],
        ], [
            'lines.required' => __('moonshine-pos::pos.errors.no_lines'),
        ]);

        return [
            'first_name' => trim((string) ($data['first_name'] ?? '')),
            'last_name' => trim((string) ($data['last_name'] ?? '')),
            'email' => (string) $data['email'],
            'payment_method' => (string) $data['payment_method'],
            'note' => isset($data['note']) ? (string) $data['note'] : null,
            'lines' => array_values(array_map(static fn (array $line): array => [
                'batch_id' => (int) $line['batch_id'],
                'quantity' => (int) $line['quantity'],
            ], $data['lines'])),
        ];
    }
}
