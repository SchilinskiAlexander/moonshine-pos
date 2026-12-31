# moonshine-pos

**English** | [Deutsch](README.de.md) | [Русский](README.ru.md)

**Selling at a stand** for the MoonShine shop: create an invoice on your phone and email it to the customer right away.
Builds on `moonshine-shop` (orders), `moonshine-invoices` (invoice PDF) and `moonshine-inventory` (batches, stock).

![moonshine-pos: Screenshot 1](https://raw.githubusercontent.com/SchilinskiAlexander/moonshine-pos/main/docs/images/pos.png)

![moonshine-pos: Screenshot 2](https://raw.githubusercontent.com/SchilinskiAlexander/moonshine-pos/main/docs/images/pos-sales.png)

## Workflow

1. Admin → Point of sale → **Open point of sale** (or directly `/admin/kasse`, on the phone as a bookmark/home screen icon).
2. First name, last name, email; tap products (search by name, SKU, batch), quantities with −/+.
3. Choose the payment method: cash, debit/credit card, PayPal, bank transfer (payment in advance). All count as paid.
4. Check the **preview** → **Send invoice**.

This creates, in one transaction: the order (paid, completed), the stock deduction of the selected batch,
and the invoice with a consecutive number. The email with the PDF is sent **immediately** (not via the queue), so that at the stand
you can see whether it went out. Failed emails can be resent on the result page.

- The form is kept as a draft in the browser (reload, screen off).
- Stock is checked with a lock when sending; overselling is rejected with a message.
- Customers are matched to a customer account by email, or one is created (CRM customer file); can be turned off.
- Sales list in the admin (Point of sale → Sales at the stand) with send status.
- CSS/JS as separate files, no inline scripts: works under a strict Content Security Policy.

## Configuration

| Key | Default | Meaning |
|---|---|---|
| `path` | `kasse` | Path below the admin prefix |
| `payment_methods` | cash, card, PayPal, bank transfer | identifier => label; `null` = package translation |
| `create_customers` (`POS_CREATE_CUSTOMERS`) | true | Match/create customer account |
| `bcc` (`POS_BCC`) | – | Copy of every invoice email |
| `complete_orders` | true | Complete the order directly |

The seller details on the invoice come from `moonshine-invoices` (`INVOICE_SELLER_*`).

## Installation

```bash
composer require schilinskialexander/moonshine-pos
php artisan migrate
```

## Related packages

| Package | Purpose | Relation |
|---|---|---|
| [moonshine-inventory](https://github.com/SchilinskiAlexander/moonshine-inventory) | Inventory with batches, stock movements and article import | required |
| [moonshine-invoices](https://github.com/SchilinskiAlexander/moonshine-invoices) | PDF invoices and cancellation invoices | required |
| [moonshine-shop](https://github.com/SchilinskiAlexander/moonshine-shop) | Shop for MoonShine: catalogue, cart, checkout, orders, promotions and customer accounts | required |
| [moonshine-analytics](https://github.com/SchilinskiAlexander/moonshine-analytics) | Sales analytics: revenue, orders, payments, products, customers, tax and CSV export | optional |

All packages target MoonShine 5: [overview on Packagist](https://packagist.org/users/SchilinskiAlexander/packages/).

## Support

If this package saves you time, you can say thank you via [GitHub Sponsors](https://github.com/sponsors/SchilinskiAlexander). I am saving up for a sailing catamaran. ⛵

## License

MIT, see [LICENSE](LICENSE).
