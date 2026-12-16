<?php
// Copyright (c) 2026 Ivan Dmytrenko (https://github.com/dmitrenkoivan/nbu-key-rates-php)
// SPDX-License-Identifier: Apache-2.0

/**
 * EN: Fetch and display the NBU Key Policy Rate and the two standing-facility rates
 *     from the same NBU Open Data feed (bank.gov.ua/NBUStatService/v1/statdirectory/key?json)
 *     without storing data in a database or local file.
 *     Compatible with PHP 5.6 through PHP 8.4 (CLI, Web, and library include).
 *
 * UA: Отримання та відображення облікової ставки НБУ та двох інших показників із того ж
 *     потоку (ставка за кредитами овернайт та ставка за депозитними сертифікатами овернайт)
 *     напряму з bank.gov.ua/NBUStatService/v1/statdirectory/key?json без збереження в БД чи файл.
 *     Сумісний з PHP від 5.6 до 8.4 (CLI, Веб та підключення як бібліотека).
 */

define('NBU_KEY_RATES_URL', 'https://bank.gov.ua/NBUStatService/v1/statdirectory/key');

/**
 * UA: Довідник трьох показників потоку НБУ `statdirectory/key`, які утворюють коридор процентних ставок НБУ:
 *     - KEY_PolicyRate: основний монетарний індикатор (орієнтир вартості грошей в економіці).
 *     - KEY_RateOvernightLoans: верхня межа коридору (кредити овернайт НБУ для банків).
 *     - KEY_RateOvernightCD: нижня межа коридору (депозитні сертифікати овернайт НБУ).
 * EN: Indicator metadata for the 3 NBU standing-facility / policy-rate corridor indicators.
 *
 * @return array
 */
function nbu_key_indicators()
{
    return array(
        'KEY_PolicyRate' => array(
            'name_ua' => 'Облікова ставка Національного банку України',
            'name_en' => 'NBU key policy rate',
            'role_ua' => 'Основний монетарний орієнтир (переглядається Правлінням НБУ 8 разів на рік)',
            'role_en' => 'Main monetary policy benchmark (reviewed by NBU Board 8 times per year)'
        ),
        'KEY_RateOvernightLoans' => array(
            'name_ua' => 'Процентна ставка за кредитами овернайт',
            'name_en' => 'Overnight loans rate',
            'role_ua' => 'Верхня межа коридору ставок (вартість залучення ліквідності банками в НБУ на 1 ніч)',
            'role_en' => 'Corridor ceiling (overnight liquidity borrowing rate from NBU)'
        ),
        'KEY_RateOvernightCD' => array(
            'name_ua' => 'Процентна ставка за депозитними сертифікатами овернайт',
            'name_en' => 'Overnight deposit certificates rate',
            'role_ua' => 'Нижня межа коридору ставок (дохідність розміщення вільної ліквідності банків у НБУ на 1 ніч)',
            'role_en' => 'Corridor floor (overnight excess liquidity placement rate at NBU)'
        )
    );
}

/**
 * UA: Формує URL запиту до API НБУ за діапазоном дат YYYYMMDD.
 * EN: Build NBU key-rates API URL for a YYYYMMDD date range.
 *
 * @param string $startYyyymmdd
 * @param string $endYyyymmdd
 * @return string
 * @throws Exception
 */
function nbu_key_build_url($startYyyymmdd, $endYyyymmdd)
{
    if (!preg_match('/^\d{8}$/', $startYyyymmdd) || !preg_match('/^\d{8}$/', $endYyyymmdd)) {
        throw new Exception('Dates must be formatted as YYYYMMDD');
    }
    return NBU_KEY_RATES_URL . '?start=' . $startYyyymmdd . '&end=' . $endYyyymmdd . '&json';
}

/**
 * UA: Виконує HTTP GET-запит через cURL або file_get_contents().
 * EN: Perform HTTP GET via cURL or file_get_contents() fallback.
 *
 * @param string $url
 * @param int    $timeout
 * @return string
 * @throws Exception
 */
function nbu_key_http_get($url, $timeout)
{
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, (int)$timeout);
        curl_setopt($ch, CURLOPT_USERAGENT, 'nbu-key-rates-php/0.1');
        $body = curl_exec($ch);
        $err = curl_error($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($body === false || $code >= 400) {
            throw new Exception('HTTP request failed: ' . ($err ? $err : 'status ' . $code));
        }
        return $body;
    }

    $ctx = stream_context_create(array(
        'http' => array(
            'method'  => 'GET',
            'timeout' => (int)$timeout,
            'header'  => "User-Agent: nbu-key-rates-php/0.1\r\n"
        )
    ));
    $body = @file_get_contents($url, false, $ctx);
    if ($body === false) {
        throw new Exception('HTTP request failed via file_get_contents');
    }
    return $body;
}

/**
 * UA: Завантажує та групує за датою всі 3 показники (облікова ставка, овернайт-кредити, овернайт-ДС).
 * EN: Fetch and pivot all 3 key-rate indicators by ISO date ('YYYY-MM-DD').
 *
 * @param string $startYyyymmdd Optional start date (defaults to $days ago)
 * @param string $endYyyymmdd   Optional end date (defaults to today UTC)
 * @param int    $days          Lookback window when $startYyyymmdd is empty (default: 7)
 * @param int    $timeout
 * @return array
 * @throws Exception
 */
function nbu_key_fetch_rates($startYyyymmdd = '', $endYyyymmdd = '', $days = 7, $timeout = 15)
{
    $end = $endYyyymmdd !== '' ? $endYyyymmdd : gmdate('Ymd');
    $start = $startYyyymmdd !== '' ? $startYyyymmdd : gmdate('Ymd', time() - ((int)$days * 86400));
    $url = nbu_key_build_url($start, $end);

    $raw = json_decode(nbu_key_http_get($url, $timeout), true);
    if (!is_array($raw)) {
        throw new Exception('Invalid JSON returned by NBU key-rates API');
    }

    $indicators = nbu_key_indicators();
    $byDate = array();

    foreach ($raw as $row) {
        $dtRaw = isset($row['dt']) ? (string)$row['dt'] : '';
        $idApi = isset($row['id_api']) ? (string)$row['id_api'] : '';
        if (!preg_match('/^(\d{4})(\d{2})(\d{2})$/', $dtRaw, $m) || !isset($indicators[$idApi])) {
            continue;
        }
        $isoDate = $m[1] . '-' . $m[2] . '-' . $m[3];
        if (!isset($byDate[$isoDate])) {
            $byDate[$isoDate] = array(
                'date' => $isoDate,
                'rates' => array()
            );
        }
        $txtUa = isset($row['txt']) && trim($row['txt']) !== '' ? trim($row['txt']) : $indicators[$idApi]['name_ua'];
        $txtEn = isset($row['txten']) && trim($row['txten']) !== '' ? trim($row['txten']) : $indicators[$idApi]['name_en'];

        $byDate[$isoDate]['rates'][$idApi] = array(
            'id_api'  => $idApi,
            'name_ua' => $txtUa,
            'name_en' => $txtEn,
            'value'   => isset($row['value']) ? (float)$row['value'] : null
        );
    }

    ksort($byDate);
    return $byDate;
}

/**
 * UA: Безпечно екранує текст для HTML.
 * EN: Escape text safely for HTML output.
 *
 * @param mixed $text
 * @return string
 */
function nbu_key_esc($text)
{
    return htmlspecialchars((string)$text, ENT_QUOTES, 'UTF-8');
}

/**
 * UA: Точка входу CLI (--date=YYYYMMDD, --start=YYYYMMDD, --end=YYYYMMDD, --days=7, --all, --json).
 * EN: CLI entry point.
 *
 * @param array $argv
 * @return int
 */
function nbu_key_cli($argv)
{
    $date = '';
    $start = '';
    $end = '';
    $days = 7;
    $showAll = false;
    $asJson = false;

    $args = array_slice($argv, 1);
    $n = count($args);
    for ($i = 0; $i < $n; $i++) {
        $arg = $args[$i];
        if (strpos($arg, '--date=') === 0) {
            $date = substr($arg, 7);
        } elseif ($arg === '--date' && $i + 1 < $n) {
            $date = $args[++$i];
        } elseif (strpos($arg, '--start=') === 0) {
            $start = substr($arg, 8);
        } elseif ($arg === '--start' && $i + 1 < $n) {
            $start = $args[++$i];
        } elseif (strpos($arg, '--end=') === 0) {
            $end = substr($arg, 6);
        } elseif ($arg === '--end' && $i + 1 < $n) {
            $end = $args[++$i];
        } elseif (strpos($arg, '--days=') === 0) {
            $days = (int)substr($arg, 7);
        } elseif ($arg === '--days' && $i + 1 < $n) {
            $days = (int)$args[++$i];
        } elseif ($arg === '--all') {
            $showAll = true;
        } elseif ($arg === '--json') {
            $asJson = true;
        }
    }

    if ($date !== '') {
        $start = $date;
        $end = $date;
    }

    try {
        $byDate = nbu_key_fetch_rates($start, $end, $days, 15);
    } catch (Exception $e) {
        fwrite(STDERR, 'Error: ' . $e->getMessage() . "\n");
        return 1;
    }

    if (count($byDate) === 0) {
        fwrite(STDERR, "No NBU key rate records returned for the selected period.\n");
        return 1;
    }

    $dates = array_keys($byDate);
    $outputList = $showAll ? array_values($byDate) : array($byDate[$dates[count($dates) - 1]]);

    if ($asJson) {
        echo json_encode($outputList) . "\n";
        return 0;
    }

    $indicators = nbu_key_indicators();
    foreach ($outputList as $day) {
        echo "NBU Key Rates (" . $day['date'] . "):\n";
        foreach ($indicators as $idApi => $meta) {
            if (isset($day['rates'][$idApi])) {
                $r = $day['rates'][$idApi];
                $val = $r['value'] !== null ? number_format((float)$r['value'], 2, '.', '') . '%' : '-';
                echo sprintf("  %-52s | %7s | %s\n", $r['name_ua'], $val, $idApi);
            }
        }
    }
    return 0;
}

/**
 * UA: Веб-точка входу (?date=YYYYMMDD, ?start=YYYYMMDD&end=YYYYMMDD, ?all=1, ?format=json).
 * EN: Web/HTTP entry point.
 */
function nbu_key_web()
{
    $date = isset($_GET['date']) ? trim($_GET['date']) : '';
    $start = $date !== '' ? $date : (isset($_GET['start']) ? trim($_GET['start']) : '');
    $end = $date !== '' ? $date : (isset($_GET['end']) ? trim($_GET['end']) : '');
    $showAll = isset($_GET['all']) && $_GET['all'] === '1';

    $error = '';
    $byDate = array();
    try {
        $byDate = nbu_key_fetch_rates($start, $end, 7, 15);
    } catch (Exception $e) {
        $error = $e->getMessage();
    }

    $dates = array_keys($byDate);
    $rows = $showAll ? array_values($byDate) : (count($dates) > 0 ? array($byDate[$dates[count($dates) - 1]]) : array());

    if (isset($_GET['format']) && $_GET['format'] === 'json') {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($error !== '' ? array('error' => $error) : $rows);
        return;
    }

    header('Content-Type: text/html; charset=utf-8');
    echo "<!doctype html><html><head><meta charset=\"utf-8\"><title>NBU Key Rates (PHP)</title></head><body>\n";
    echo "<h2>Облікова ставка НБУ та ставки овернайт / NBU Key Policy Rates (bank.gov.ua)</h2>\n";
    if ($error !== '') {
        echo '<p style="color:red">Error / Помилка: ' . nbu_key_esc($error) . "</p></body></html>";
        return;
    }
    echo '<p><a href="?all=0">Latest / Остання дата</a> | <a href="?all=1">Last 7 days / Останні 7 днів</a></p>' . "\n";
    echo "<table border=\"1\" cellpadding=\"6\" cellspacing=\"0\"><tr><th>Date / Дата</th><th>Indicator / Показник</th><th>ID</th><th>Rate (% p.a.)</th></tr>\n";
    $indicators = nbu_key_indicators();
    foreach ($rows as $day) {
        foreach ($indicators as $idApi => $meta) {
            if (!isset($day['rates'][$idApi])) {
                continue;
            }
            $r = $day['rates'][$idApi];
            echo '<tr><td>' . nbu_key_esc($day['date']) . '</td>'
                . '<td>' . nbu_key_esc($r['name_ua']) . '<br><small>' . nbu_esc_or_plain($r['name_en']) . '</small></td>'
                . '<td><code>' . nbu_key_esc($idApi) . '</code></td>'
                . '<td align="right"><b>' . number_format((float)$r['value'], 2, '.', '') . "%</b></td></tr>\n";
        }
    }
    echo "</table></body></html>\n";
}

function nbu_esc_or_plain($text)
{
    return nbu_key_esc($text);
}

// Run CLI or Web handler only when invoked directly (safe to require_once as a library).
if (php_sapi_name() === 'cli' && isset($argv) && isset($argv[0]) && realpath($argv[0]) === realpath(__FILE__)) {
    exit(nbu_key_cli($argv));
} elseif (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === realpath(__FILE__)) {
    nbu_key_web();
}
