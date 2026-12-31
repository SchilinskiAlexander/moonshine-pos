<?php

declare(strict_types=1);

return [
    /*
    | Pfad der Kasse unterhalb des Admin-Präfixes (z. B. /admin/kasse).
    */
    'path' => 'kasse',

    /*
    | Helles Logo für die dunkle Kopfzeile der Kasse (Pfad oder URL), sonst App-Name.
    */
    'logo' => env('POS_LOGO'),

    /*
    | Zahlarten am Stand. Alle gelten als sofort bezahlt (die Ware wird
    | übergeben), die Rechnung wird direkt als bezahlt ausgestellt.
    | Kennung => Bezeichnung auf Rechnung und in der Bestellung;
    | null = Übersetzung `moonshine-pos::pos.methods.<Kennung>`.
    */
    'payment_methods' => [
        'pos_cash' => null,
        'pos_card' => null,
        'pos_paypal' => null,
        'pos_transfer' => null,
    ],

    /*
    | Kundenkonto anlegen bzw. per E-Mail zuordnen, damit Käufe am Stand in
    | der CRM-Kundenkartei erscheinen. Das Konto hat ein Zufallspasswort und
    | ist ohne Shop-Frontend nicht zum Anmelden gedacht.
    */
    'create_customers' => (bool) env('POS_CREATE_CUSTOMERS', true),

    /*
    | Kopie jeder Rechnungsmail (BCC), z. B. für die Buchhaltung. Leer = keine.
    */
    'bcc' => env('POS_BCC'),

    /*
    | Bestellung nach dem Verkauf abschließen (Ware übergeben).
    */
    'complete_orders' => true,
];
