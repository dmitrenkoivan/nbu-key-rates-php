# NBU Key Policy Rate & Overnight Rates — PHP (5.6 – 8.4)

## Українською

Легкий скрипт та бібліотека на **PHP (від 5.6 до 8.4)** без зовнішніх залежностей, який завантажує з API **НБУ** (`https://bank.gov.ua/NBUStatService/v1/statdirectory/key?json`) **без збереження даних у БД чи файл** та відображає всі **три показники** коридору процентних ставок НБУ:

### Що означають ці 3 показники (Коридор процентних ставок НБУ)

1. **Облікова ставка НБУ (`KEY_PolicyRate`)** — базовий індикатор монетарної політики України. Визначає орієнтир вартості гривневих ресурсів в економіці та міжбанківських ставок. Переглядається Правлінням НБУ 8 разів на рік.
2. **Процентна ставка за кредитами овернайт (`KEY_RateOvernightLoans`)** — **верхня межа** коридору ставок НБУ. За цією ставкою комерційні банки можуть залучити у НБУ короткострокові кредити на одну ніч (постійний доступ для підтримки ліквідності).
3. **Процентна ставка за депозитними сертифікатами овернайт (`KEY_RateOvernightCD`)** — **нижня межа** коридору ставок НБУ. За цією ставкою банки розміщують надлишкову вільну ліквідність у депозитні сертифікати НБУ на одну ніч.

### Графік перегляду облікової ставки НБУ (2026 та початок 2027)

Правління НБУ проводить **8 засідань з питань монетарної політики на рік** (4 із макроекономічним прогнозом — січень, квітень, липень, жовтень; 4 з оцінки ризиків — березень, червень, вересень, грудень). Рішення оголошуються у **четвер о 14:00** та набувають чинності з наступного дня (п'ятниці):

| Цикл / Місяць | Дата набуття чинності | Тип засідання | Облікова ставка (`KEY_PolicyRate`) |
|---|---|---|---|
| Січень 2026 | `30.01.2026` | Прогнозний цикл | `15.0%` (знижено з `15.5%`) |
| Березень 2026 | `20.03.2026` | Оцінка ризиків | `15.0%` (без змін) |
| Квітень / Травень 2026 | `01.05.2026` | Прогнозний цикл | `15.0%` (без змін) |
| Червень 2026 | `19.06.2026` | Оцінка ризиків | `15.0%` (без змін) |
| Липень 2026 | `31.07.2026` | Прогнозний цикл | `15.5%` (підвищено з `15.0%`) |
| Вересень 2026 | `18.09.2026` | Оцінка ризиків | `16.0%` (підвищено з `15.5%`) |
| Жовтень 2026 | `30.10.2026` | Прогнозний цикл | `16.5%` (підвищено з `16.0%`) |
| Грудень 2026 | Середина грудня 2026 | Оцінка ризиків | Засідання грудня |
| Січень 2027 | Оголошення `28.01.2027` | Прогнозний цикл | Засідання КМП 26–27.01.2027, Правління 28.01.2027 |

*(Джерело: [Національний банк України — Монетарна політика](https://bank.gov.ua/).)*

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
