# moonshine-pos

[English](README.md) | **Deutsch** | [Русский](README.ru.md)

**Verkauf am Stand** für den MoonShine-Shop: Rechnung am Handy erstellen und dem Kunden sofort per Mail schicken.
Baut auf `moonshine-shop` (Bestellungen), `moonshine-invoices` (Rechnungs-PDF) und `moonshine-inventory` (Chargen, Bestand) auf.

![moonshine-pos: Bildschirmfoto 1](https://raw.githubusercontent.com/SchilinskiAlexander/moonshine-pos/main/docs/images/pos.png)

![moonshine-pos: Bildschirmfoto 2](https://raw.githubusercontent.com/SchilinskiAlexander/moonshine-pos/main/docs/images/pos-sales.png)

## Ablauf

1. Admin → Kasse → **Kasse öffnen** (oder direkt `/admin/kasse`, am Handy als Lesezeichen/Startbildschirm).
2. Vorname, Nachname, E-Mail; Produkte antippen (Suche nach Name, Artikelnummer, Charge), Mengen mit −/+.
3. Zahlart wählen: Bar, EC-/Kreditkarte, PayPal, Überweisung (Vorkasse). Alle gelten als bezahlt.
4. **Vorschau** prüfen → **Rechnung senden**.

Dabei entsteht in einer Transaktion: Bestellung (bezahlt, abgeschlossen), Lagerabbuchung der gewählten Charge,
Rechnung mit fortlaufender Nummer. Die Mail mit PDF geht **sofort** raus (nicht über die Queue), damit am Stand
sichtbar ist, ob sie angekommen ist. Fehlgeschlagene Mails lassen sich auf der Ergebnisseite erneut senden.

- Formular wird als Entwurf im Browser gehalten (Neuladen, Bildschirm aus).
- Bestand wird beim Senden gesperrt geprüft; Überverkauf wird mit Hinweis abgelehnt.
- Kunden werden per E-Mail einem Kundenkonto zugeordnet bzw. angelegt (CRM-Kundenkartei), abschaltbar.
- Verkaufsliste im Admin (Kasse → Verkäufe am Stand) mit Sendestatus.
- CSS/JS als eigene Dateien, keine Inline-Skripte: läuft unter strenger Content-Security-Policy.

## Konfiguration

| Schlüssel | Standard | Bedeutung |
|---|---|---|
| `path` | `kasse` | Pfad unter dem Admin-Präfix |
| `payment_methods` | Bar, Karte, PayPal, Überweisung | Kennung => Bezeichnung; `null` = Übersetzung des Pakets |
| `create_customers` (`POS_CREATE_CUSTOMERS`) | true | Kundenkonto zuordnen/anlegen |
| `bcc` (`POS_BCC`) | – | Kopie jeder Rechnungsmail |
| `complete_orders` | true | Bestellung direkt abschließen |

Verkäuferangaben auf der Rechnung kommen aus `moonshine-invoices` (`INVOICE_SELLER_*`).

## Installation

```bash
composer require schilinskialexander/moonshine-pos
php artisan migrate
```

## Verwandte Pakete

| Paket | Zweck | Beziehung |
|---|---|---|
| [moonshine-inventory](https://github.com/SchilinskiAlexander/moonshine-inventory/blob/main/README.de.md) | Lager mit Chargen, Bewegungen und Artikelimport | erforderlich |
| [moonshine-invoices](https://github.com/SchilinskiAlexander/moonshine-invoices/blob/main/README.de.md) | PDF-Rechnungen und Stornorechnungen | erforderlich |
| [moonshine-shop](https://github.com/SchilinskiAlexander/moonshine-shop/blob/main/README.de.md) | Shop: Katalog, Warenkorb, Kasse, Bestellungen, Kundenkonto | erforderlich |
| [moonshine-analytics](https://github.com/SchilinskiAlexander/moonshine-analytics/blob/main/README.de.md) | Verkaufsauswertungen: Umsatz, Bestellungen, Kunden, Steuern, CSV | optional |

Alle Pakete sind für MoonShine 5: [Übersicht auf Packagist](https://packagist.org/users/SchilinskiAlexander/packages/).

## Unterstützen

Wenn dir dieses Paket Zeit spart, kannst du dich über [GitHub Sponsors](https://github.com/sponsors/SchilinskiAlexander) bedanken. Ich spare auf einen Segelkatamaran. ⛵

## Lizenz

MIT, siehe [LICENSE](LICENSE).
