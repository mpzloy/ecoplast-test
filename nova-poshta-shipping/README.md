# Nova Poshta Shipping for WooCommerce

> Плагін інтеграції служби доставки **Нова Пошта** з **WooCommerce**.  
> Автоматично розраховує вартість доставки через офіційний API, підтримує webhooks для синхронізації статусів посилок, веде детальні логи.

---

## Можливості

| Функція | Деталі |
|---|---|
| 🚚 **Власний метод доставки** | Зареєстровано як стандартний WooCommerce Shipping Method, працює в зонах доставки |
| 🔗 **Інтеграція з API НП** | Розрахунок тарифів в реальному часі через `InternetDocument/getDocumentPrice` |
| ⚙️ **Сторінка налаштувань** | WooCommerce → Нова Пошта: API-ключ, місто відправника, webhook-секрет, рівень логів |
| ✅ **Валідація** | Server-side валідація форми налаштувань та полів checkout |
| 💾 **Збереження в замовленні** | `_np_city`, `_np_warehouse`, `_np_ttn`, `_np_last_status` зберігаються як order meta |
| 🔔 **Webhooks** | REST-ендпоінт `POST /wp-json/nova-poshta/v1/webhook` з верифікацією HMAC-SHA256 |
| 📋 **Логування** | Власна таблиця БД + WC Logger; рівні debug/info/warning/error; автоочищення через 30 днів |
| 🔒 **Безпека** | Nonce на всіх формах, sanitize/escape скрізь, HPOS-сумісний |

---

## Вимоги

- PHP **8.0** або вище
- WordPress **6.0** або вище
- WooCommerce **7.0** або вище
- Активний SSL (рекомендовано для webhook)

---

## Встановлення

### Варіант 1 — Через FTP / файловий менеджер

1. Завантажте або клонуйте репозиторій:
   ```bash
   git clone https://github.com/example/nova-poshta-shipping.git
   ```
2. Скопіюйте папку `nova-poshta-shipping` до:
   ```
   wp-content/plugins/nova-poshta-shipping/
   ```
3. У WordPress-адмінці перейдіть до **Плагіни → Встановлені плагіни** і натисніть **Активувати** навпроти *Nova Poshta Shipping for WooCommerce*.

### Варіант 2 — Через WP-CLI

```bash
wp plugin install /path/to/nova-poshta-shipping.zip --activate
```

### Варіант 3 — ZIP-архів через адмінку

1. Запакуйте папку `nova-poshta-shipping` у ZIP-архів.
2. **Плагіни → Додати новий → Завантажити плагін**.
3. Оберіть ZIP, натисніть **Встановити зараз**, потім **Активувати**.

---

## Налаштування

### 1. API-ключ

1. Увійдіть до [my.novaposhta.ua](https://my.novaposhta.ua/settings/index#apikeys).
2. Перейдіть до **Налаштування → API**.
3. Скопіюйте або згенеруйте ключ.
4. У WordPress: **WooCommerce → Нова Пошта → Налаштування → API-ключ**.
5. Натисніть **Перевірити з'єднання** — якщо все гаразд, побачите зелений статус.

### 2. Ref міста відправника

Ref — унікальний UUID міста в системі НП. Щоб його знайти:

```bash
curl -X POST https://api.novaposhta.ua/v2.0/json/ \
  -H 'Content-Type: application/json' \
  -d '{
    "apiKey": "ВАШ_КЛЮЧ",
    "modelName": "Address",
    "calledMethod": "getCities",
    "methodProperties": { "FindByString": "Київ" }
  }'
```

Скопіюйте значення поля `Ref` потрібного міста.

### 3. Зона доставки

1. **WooCommerce → Налаштування → Доставка → Зони доставки**.
2. Додайте або відредагуйте зону.
3. Натисніть **Додати метод доставки → Нова Пошта**.
4. Налаштуйте тип доставки (Відділення→Відділення / Кур'єр), безкоштовний поріг, резервну вартість.

### 4. Webhook (синхронізація статусів)

1. Згенеруйте **Webhook-секрет** (кнопка у налаштуваннях).
2. Скопіюйте **Webhook URL**:
   ```
   https://your-site.com/wp-json/nova-poshta/v1/webhook
   ```
3. У кабінеті НП (або через Zapier/Make) налаштуйте відправку POST-запитів на цей URL із заголовком:
   ```
   X-NP-Signature: <HMAC-SHA256(body, secret)>
   ```
4. Тіло запиту (JSON):
   ```json
   {
     "ttn": "20450000000001",
     "status": "Delivered"
   }
   ```

Підтримувані статуси НП та їх відповідники WooCommerce:

| Статус НП | Статус WC |
|---|---|
| `Delivered` | `completed` |
| `Arrived` | `on-hold` |
| `InCity` | `processing` |
| `WaitingForPick` | `on-hold` |
| `Returned` | `refunded` |
| `Lost` / `NotDelivered` | `failed` |

Зіставлення можна перевизначити через фільтр:
```php
add_filter( 'np_shipping_status_map', function( array $map, string $np_status ): array {
    $map['CustomStatus'] = 'on-hold';
    return $map;
}, 10, 2 );
```

---

## REST API (для розробників)

| Метод | URL | Опис |
|---|---|---|
| `POST` | `/wp-json/nova-poshta/v1/webhook` | Прийом webhook від НП |
| `GET` | `/wp-json/nova-poshta/v1/cities?query=Київ` | Пошук міст |
| `GET` | `/wp-json/nova-poshta/v1/warehouses?city_ref=UUID` | Відділення міста |

---

## Хуки для розробників

```php
// Реакція на webhook-подію
add_action( 'np_shipping_webhook_received', function( WC_Order $order, string $ttn, string $status ): void {
    // Ваш код
}, 10, 3 );

// Перевизначення зіставлення статусів
add_filter( 'np_shipping_status_map', function( array $map, string $status ): array {
    return $map;
}, 10, 2 );
```

---

## Дані замовлення

| Meta-ключ | Вміст |
|---|---|
| `_np_city` | Місто отримувача |
| `_np_warehouse` | Відділення / поштомат |
| `_np_delivery_type` | Тип доставки |
| `_np_ttn` | Номер ТТН (заповнюється вручну або через webhook) |
| `_np_last_status` | Останній статус від НП |
| `_np_last_status_time` | Час останнього оновлення статусу |

---

## Логи

Логи зберігаються у таблиці `{prefix}np_shipping_logs` та у стандартному WC Logger (`WooCommerce → Стан → Логи → nova-poshta-shipping`).

- Перегляд: **WooCommerce → Нова Пошта → Логи**
- Фільтрація за рівнем
- Автоматичне очищення через 30 днів (cron)
- Ручне очищення кнопкою в адмінці

---

## Безпека

- Всі форми захищені **WordPress nonce**
- Вхідні дані **sanitize** на всіх рівнях
- Вивід екранується через `esc_html`, `esc_attr`, `esc_url`
- Webhook верифікується через **HMAC-SHA256**
- Паролі API зберігаються в `wp_options` (без передачі в лог)
- Перевірки `current_user_can( 'manage_woocommerce' )`

---

## Структура файлів

```
nova-poshta-shipping/
├── nova-poshta-shipping.php       # Головний файл плагіну
├── README.md
├── includes/
│   ├── class-np-shipping-method.php  # WC_Shipping_Method: тарифи, checkout, мета
│   ├── class-np-api.php              # HTTP-клієнт для API НП
│   ├── class-np-logger.php           # Логування до БД та WC Logger
│   └── class-np-webhook.php          # REST API: webhook + cities + warehouses
├── admin/
│   └── class-np-admin.php            # Сторінка налаштувань, колонка ТТН
└── assets/
    ├── css/admin.css
    └── js/admin.js
```

---

## Ліцензія

[GPL v2 or later](https://www.gnu.org/licenses/gpl-2.0.html)


