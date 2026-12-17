# NBU Key Policy Rate & Overnight Rates — PHP (5.6 – 8.4)

## Українською

Легкий скрипт та бібліотека на **PHP (від 5.6 до 8.4)** без зовнішніх залежностей, який завантажує з API **НБУ** (`https://bank.gov.ua/NBUStatService/v1/statdirectory/key?json`) **без збереження даних у БД чи файл** та відображає всі **три показники** коридору процентних ставок НБУ:

### Що означають ці 3 показники (Коридор процентних ставок НБУ)

1. **Облікова ставка НБУ (`KEY_PolicyRate`)** — базовий індикатор монетарної політики України. Визначає орієнтир вартості гривневих ресурсів в економіці та міжбанківських ставок. Переглядається Правлінням НБУ 8 разів на рік.
2. **Процентна ставка за кредитами овернайт (`KEY_RateOvernightLoans`)** — **верхня межа** коридору ставок НБУ. За цією ставкою комерційні банки можуть залучити у НБУ короткострокові кредити на одну ніч (постійний доступ для підтримки ліквідності).
3. **Процентна ставка за депозитними сертифікатами овернайт (`KEY_RateOvernightCD`)** — **нижня межа** коридору ставок НБУ. За цією ставкою банки розміщують надлишкову вільну ліквідність у депозитні сертифікати НБУ на одну ніч.

### Графік засідань Правління НБУ щодо облікової ставки на 2027 рік

Правління НБУ проводить **8 засідань з питань монетарної політики на рік**. Рішення оголошуються у **четвер о 14:00** та набувають чинності з наступного дня (п'ятниці). Офіційний графік на **2027 рік** ([`bank.gov.ua/ua/monetary/schedule`](https://bank.gov.ua/ua/monetary/schedule)):

| Засідання КМП (2027) | Засідання Правління / Оголошення рішення | Інфляційний звіт | Підсумки дискусії КМП |
|---|---|---|---|
| `26–27 січня` | `28 січня 2027` | `04 лютого` | `08 лютого` |
| `09–10 березня` | `11 березня 2027` | — | `22 березня` |
| `27–28 квітня` | `29 квітня 2027` | `06 травня` | `10 травня` |
| `08–09 червня` | `10 червня 2027` | — | `21 червня` |
| `20–21 липня` | `22 липня 2027` | `29 липня` | `02 серпня` |
| `31 серпня – 01 вересня` | `02 вересня 2027` | — | `13 вересня` |
| `19–20 жовтня` | `21 жовтня 2027` | `28 жовтня` | `01 листопада` |
| `14–15 грудня` | `16 грудня 2027` | — | `27 грудня` |

#### Рішення щодо облікової ставки у 2026 році

| Засідання Правління (2026) | Рішення щодо облікової ставки (`KEY_PolicyRate`) |
|---|---|
| `29 січня 2026` | Знизити до `15.0%` річних (діє з `30.01.2026`) |
| `19 березня 2026` | Зберегти на рівні `15.0%` річних |
| `30 квітня 2026` | Зберегти на рівні `15.0%` річних |
| `18 червня 2026` | Зберегти на рівні `15.0%` річних |
| `30 липня 2026` | Підвищити до `15.5%` річних |
| `17 вересня 2026` | Підвищити до `16.0%` річних |
| `29 жовтня 2026` | Підвищити до `16.5%` річних |
| `17 грудня 2026` | Заплановане засідання грудня 2026 |

### Вимоги
- **PHP `5.6 – 8.4`** із розширенням `curl` (або `allow_url_fopen`) та `json`.
- Встановлення на Ubuntu / Kubuntu:
  ```bash
  sudo apt update && sudo apt install -y php-cli php-curl
  ```

### Швидкий старт (CLI та Веб)
```bash
# Остання дата (всі 3 показники)
php key_rates.php

# Усі дні за останні 14 днів або конкретна дата YYYYMMDD
php key_rates.php --days=14 --all
php key_rates.php --date=20261215 --json

# Веб-режим
php -S localhost:8000 key_rates.php
```

### HTML + JS: вибір дати/діапазону та показників

Файл [`index.html`](./index.html) — автономна сторінка (без сервера й залежностей): оберіть **одну дату або діапазон**, відмітьте потрібні **показники** (облікова ставка, кредити овернайт, депозитні сертифікати овернайт) і отримайте таблицю. Є кнопки швидкого вибору «30 днів» та «Рік». Дані завантажуються напряму з `bank.gov.ua` і ніде не зберігаються.

```bash
# Відкрити в браузері або запустити локально
php -S localhost:8000
# потім http://localhost:8000/index.html
```

*Single date or range + indicator checkboxes → table; `fetch` goes directly to `bank.gov.ua` (if your browser blocks it via CORS, serve the page through any web server or use `key_rates.php?format=json`).*

### Використання як PHP-бібліотека
```php
<?php
require_once 'key_rates.php';

$ratesByDate = nbu_key_fetch_rates('', '', 7, 15);
```

---

## English

A zero-dependency **PHP (5.6 – 8.4)** script and library to fetch and display the **NBU Key Policy Rate** and the **two standing-facility overnight rates** returned in the same NBU API feed (`statdirectory/key?json`), without storing data in any database or local file.

### What the 3 Indicators Mean (NBU Interest Rate Corridor)

1. **`KEY_PolicyRate` (NBU Key Policy Rate):** The primary monetary policy rate set by the NBU Board (8 times per year) to anchor UAH money-market rates and inflation expectations.
2. **`KEY_RateOvernightLoans` (Overnight Loans Rate):** The **ceiling** of the NBU interest rate corridor—the rate at which banks borrow overnight liquidity from the NBU under standing facilities.
3. **`KEY_RateOvernightCD` (Overnight Deposit Certificates Rate):** The **floor** of the NBU interest rate corridor—the rate paid by the NBU on banks' overnight excess liquidity placements.

### License & Legal Notice
- Released under the [Apache-2.0 License](./LICENSE) (see [NOTICE](./NOTICE) for required attribution to Ivan Dmytrenko and this repository).
- Data retrieved live from [National Bank of Ukraine Open Data API](https://bank.gov.ua/en/about/open-data) (`bank.gov.ua`).

### Related Projects
- [nbu-uonia-php](https://github.com/dmitrenkoivan/nbu-uonia-php) — PHP (5.6–8.4) NBU UONIA overnight index fetcher
- [nbu-fx-rates-php](https://github.com/dmitrenkoivan/nbu-fx-rates-php) — PHP (5.0–8.4) official NBU exchange rates importer
- [nbu-currencies-parser-php](https://github.com/dmitrenkoivan/nbu-currencies-parser-php) — PHP (5.0–8.4) parser for active & historical NBU currency codes
