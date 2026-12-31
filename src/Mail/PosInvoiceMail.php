<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShinePos\Mail;

use Illuminate\Mail\Attachment;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use SchilinskiAlexander\MoonShineInvoices\InvoiceService;
use SchilinskiAlexander\MoonShinePos\Models\Sale;

/**
 * Rechnung zum Kauf am Stand, PDF im Anhang.
 */
final class PosInvoiceMail extends Mailable
{
    public function __construct(public readonly Sale $sale) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: (string) __('moonshine-pos::pos.mail.subject', [
                'number' => $this->sale->invoice->number ?? $this->sale->order->number ?? '',
                'seller' => $this->seller(),
            ]),
        );
    }

    public function content(): Content
    {
        $this->sale->loadMissing('order.lineItems');

        return new Content(
            view: 'moonshine-pos::mail.invoice',
            with: [
                'sale' => $this->sale,
                'order' => $this->sale->order,
                'seller' => $this->seller(),
            ],
        );
    }

    /**
     * @return list<Attachment>
     */
    public function attachments(): array
    {
        $invoice = $this->sale->invoice;

        if ($invoice === null) {
            return [];
        }

        return [
            Attachment::fromData(static fn (): string => app(InvoiceService::class)->pdf($invoice), $invoice->fileName())
                ->withMime('application/pdf'),
        ];
    }

    private function seller(): string
    {
        return (string) (config('moonshine-invoices.seller.name') ?: config('app.name'));
    }
}
