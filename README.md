# NBU Key Policy Rate & Overnight Rates — PHP (5.6 – 8.4)

## Українською

Легкий скрипт та бібліотека на **PHP (від 5.6 до 8.4)** без зовнішніх залежностей, який завантажує з API **НБУ** (`https://bank.gov.ua/NBUStatService/v1/statdirectory/key?json`) **без збереження даних у БД чи файл** та коректно відображає всі **три показники** із цього потоку:

1. **Облікова ставка Національного банку України** (`KEY_PolicyRate`)
2. **Процентна ставка за кредитами овернайт** (`KEY_RateOvernightLoans`)
3. **Процентна ставка за депозитними сертифікатами овернайт** (`KEY_RateOvernightCD`)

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

### License & Legal Notice
- Released under the [Apache-2.0 License](./LICENSE) (see [NOTICE](./NOTICE) for required attribution to Ivan Dmytrenko and this repository).
- Data retrieved live from [National Bank of Ukraine Open Data API](https://bank.gov.ua/en/about/open-data) (`bank.gov.ua`).

### Related Projects
- [nbu-uonia-php](https://github.com/dmitrenkoivan/nbu-uonia-php) — PHP (5.6–8.4) NBU UONIA overnight index fetcher
- [nbu-fx-rates-php](https://github.com/dmitrenkoivan/nbu-fx-rates-php) — PHP (5.0–8.4) official NBU exchange rates importer
- [nbu-currencies-parser-php](https://github.com/dmitrenkoivan/nbu-currencies-parser-php) — PHP (5.0–8.4) parser for active & historical NBU currency codes
