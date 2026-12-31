<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShinePos\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use SchilinskiAlexander\MoonShineInvoices\Models\Invoice;
use SchilinskiAlexander\MoonShinePos\Support\PaymentMethods;
use SchilinskiAlexander\MoonShineShop\Models\Order;

/**
 * Verkauf am Stand: verweist auf die Bestellung und die Rechnung.
 *
 * @property int $id
 * @property int $order_id
 * @property int|null $invoice_id
 * @property int|null $admin_id
 * @property string $payment_method
 * @property string $first_name
 * @property string $last_name
 * @property string $email
 * @property int $total
 * @property Carbon|null $sent_at
 * @property string|null $send_error
 * @property Carbon $created_at
 * @property-read Order|null $order
 * @property-read Invoice|null $invoice
 */
class Sale extends Model
{
    protected $table = 'pos_sales';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'total' => 'integer',
            'sent_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * @return BelongsTo<Invoice, $this>
     */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function hasName(): bool
    {
        return trim($this->first_name.' '.$this->last_name) !== '';
    }

    /** Name des Kunden; ohne Namen die E-Mail-Adresse. */
    public function customerName(): string
    {
        return $this->hasName() ? trim($this->first_name.' '.$this->last_name) : $this->email;
    }

    public function paymentTitle(): string
    {
        return PaymentMethods::label((string) $this->payment_method);
    }
}
