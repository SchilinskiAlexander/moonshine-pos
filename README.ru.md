# moonshine-pos

[English](README.md) | [Deutsch](README.de.md) | **Русский**

**Продажа на стенде** для магазина MoonShine: создайте счет на телефоне и сразу отправьте его клиенту по электронной почте.
Основан на `moonshine-shop` (заказы), `moonshine-invoices` (счет в PDF) и `moonshine-inventory` (партии, остатки).

![moonshine-pos: Снимок экрана 1](https://raw.githubusercontent.com/SchilinskiAlexander/moonshine-pos/main/docs/images/pos.png)

![moonshine-pos: Снимок экрана 2](https://raw.githubusercontent.com/SchilinskiAlexander/moonshine-pos/main/docs/images/pos-sales.png)

## Порядок работы

1. Админ-панель → «Касса» → **«Открыть кассу»** (или напрямую `/admin/kasse`, на телефоне как закладка или значок на главном экране).
2. Имя, фамилия, e-mail; выберите товары касанием (поиск по названию, артикулу, партии), количество меняется кнопками −/+.
3. Выберите способ оплаты: наличные, банковская карта, PayPal, банковский перевод (предоплата). Все считаются оплаченными.
4. Проверьте **предпросмотр** → **«Отправить счет»**.

При этом в одной транзакции создаются: заказ (оплачен, выполнен), списание выбранной партии со склада
и счет с последовательным номером. Письмо с PDF отправляется **сразу** (не через очередь), чтобы прямо на стенде
было видно, ушло ли оно. Неотправленные письма можно отправить повторно на странице результата.

- Форма сохраняется в браузере как черновик (обновление страницы, выключение экрана).
- Остаток проверяется при отправке с блокировкой; продажа сверх остатка отклоняется с сообщением.
- Клиент сопоставляется с личным кабинетом по e-mail, либо создается новый (карточка клиента в CRM); можно отключить.
- Список продаж в админ-панели («Касса» → «Продажи на стенде») со статусом отправки.
- CSS/JS в отдельных файлах, без встроенных скриптов: работает при строгой Content Security Policy.

## Настройка

| Ключ | По умолчанию | Значение |
|---|---|---|
| `path` | `kasse` | Путь после префикса админ-панели |
| `payment_methods` | наличные, карта, PayPal, банковский перевод | идентификатор => название; `null` = перевод из пакета |
| `create_customers` (`POS_CREATE_CUSTOMERS`) | true | Сопоставлять или создавать личный кабинет |
| `bcc` (`POS_BCC`) | – | Копия каждого письма со счетом |
| `complete_orders` | true | Сразу завершать заказ |

Данные продавца в счете берутся из `moonshine-invoices` (`INVOICE_SELLER_*`).

## Установка

```bash
composer require schilinskialexander/moonshine-pos
php artisan migrate
```

## Связанные пакеты

| Пакет | Назначение | Связь |
|---|---|---|
| [moonshine-inventory](https://github.com/SchilinskiAlexander/moonshine-inventory/blob/main/README.ru.md) | Склад с партиями, движениями и импортом товаров | обязателен |
| [moonshine-invoices](https://github.com/SchilinskiAlexander/moonshine-invoices/blob/main/README.ru.md) | Счета и сторнирующие счета в PDF | обязателен |
| [moonshine-shop](https://github.com/SchilinskiAlexander/moonshine-shop/blob/main/README.ru.md) | Магазин: каталог, корзина, оформление, заказы, личный кабинет | обязателен |
| [moonshine-analytics](https://github.com/SchilinskiAlexander/moonshine-analytics/blob/main/README.ru.md) | Аналитика продаж: выручка, заказы, клиенты, налоги, CSV | необязателен |

Все пакеты предназначены для MoonShine 5: [обзор на Packagist](https://packagist.org/users/SchilinskiAlexander/packages/).

## Поддержать проект

Если этот пакет экономит вам время, вы можете сказать спасибо через [GitHub Sponsors](https://github.com/sponsors/SchilinskiAlexander). Я коплю на парусный катамаран. ⛵

## Лицензия

MIT, см. [LICENSE](LICENSE).
