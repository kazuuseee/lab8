<?php
date_default_timezone_set('Europe/Kyiv');

$apiUrl = 'http://lab.vntu.org/api-server/lab8.php';
$queryParams = [
    'user' => 'student',
    'pass' => 'p@ssw0rd',
];

$fullUrl = $apiUrl . '?' . http_build_query($queryParams);
$errorMsg = '';
$rawJson = '';

/**
 * Отримує JSON через file_get_contents() із резервним варіантом через cURL
 */
function fetchJsonFromApi(string $url, string &$errorOut): ?string
{
    if (ini_get('allow_url_fopen')) {
        $context = stream_context_create([
            'http' => [
                'method'  => 'GET',
                'timeout' => 15,
                'header'  => "Accept: application/json\r\nUser-Agent: PHP-Lab8-Client\r\n",
            ],
        ]);
        $result = @file_get_contents($url, false, $context);
        if ($result !== false && trim($result) !== '') {
            return $result;
        }
    }

    if (function_exists('curl_init')) {
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL            => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_HTTPHEADER     => ['Accept: application/json'],
        ]);
        $result = curl_exec($ch);
        $curlErr = curl_error($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($result !== false && $curlErr === '' && $httpCode >= 200 && $httpCode < 300) {
            return (string)$result;
        }
        $errorOut = $curlErr !== '' ? "Помилка cURL: {$curlErr}" : "HTTP статус відповіді: {$httpCode}";
        return null;
    }

    $errorOut = 'Не вдалося отримати дані: увімкніть allow_url_fopen або розширення cURL у PHP.';
    return null;
}

/**
 * Перевіряє, чи схожий об'єкт/масив на запис про людину
 */
function isPersonRecord($item): bool
{
    if (!is_object($item) && !is_array($item)) {
        return false;
    }
    $arr = (array)$item;
    if (empty($arr)) {
        return false;
    }

    // Якщо елемент містить вкладені списки/об'єкти без скалярних полів — це, скоріше за все, контейнер
    $scalarCount = 0;
    foreach ($arr as $val) {
        if (is_scalar($val) || $val === null) {
            $scalarCount++;
        }
    }
    return $scalarCount > 0;
}

/**
 * Рекурсивно збирає всі записи про людей в один масив
 */
function collectPeopleRecords($node, array &$people): void
{
    if (is_object($node)) {
        if (isPersonRecord($node)) {
            $people[] = $node;
            return;
        }
        foreach (get_object_vars($node) as $child) {
            collectPeopleRecords($child, $people);
        }
        return;
    }

    if (is_array($node)) {
        // Якщо це асоціативний масив із полями запису (наприклад, при вкладеній структурі)
        $isAssoc = array_keys($node) !== range(0, count($node) - 1);
        if ($isAssoc && isPersonRecord($node)) {
            $people[] = (object)$node;
            return;
        }
        foreach ($node as $child) {
            collectPeopleRecords($child, $people);
        }
    }
}

$rawJson = fetchJsonFromApi($fullUrl, $errorMsg) ?? '';
$people = [];
$decoded = null;

if ($rawJson !== '') {
    // 2. Перетворення JSON-коду в об'єкти PHP (associative = false)
    $decoded = json_decode($rawJson, false);

    if (json_last_error() !== JSON_ERROR_NONE) {
        $errorMsg = 'Помилка декодування JSON: ' . json_last_error_msg();
    } else {
        // 3. Об'єднання всіх записів про людей в один масив
        collectPeopleRecords($decoded, $people);
    }
}

// Збираємо всі ключі властивостей об'єктів для заголовків таблиці
$columns = [];
foreach ($people as $person) {
    foreach (get_object_vars($person) as $key => $val) {
        if (!in_array($key, $columns, true)) {
            $columns[] = $key;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title>Coffee Time — Дані з API (JSON у таблицю)</title>
    <link rel="stylesheet" href="styles.css">
    <style>
        .table-wrap {
            overflow-x: auto;
            margin: 20px 0;
        }

        .notice-error {
            background-color: #fdf2f2;
            border-left: 4px solid #b91c1c;
            color: #991b1b;
            padding: 14px 18px;
            border-radius: 6px;
            margin-bottom: 20px;
        }

        .meta-info {
            background-color: #f9f7f3;
            border: 1px solid #e2ddd9;
            border-radius: 6px;
            padding: 12px 16px;
            margin-bottom: 20px;
            font-size: 0.95rem;
        }

        details.raw-json {
            margin-top: 24px;
            background-color: #f9f7f3;
            border: 1px solid #e2ddd9;
            border-radius: 6px;
            padding: 12px 16px;
        }

        details.raw-json pre {
            white-space: pre-wrap;
            word-break: break-word;
            margin: 10px 0 0;
            font-size: 0.85rem;
        }
    </style>
</head>
<body>

    <header class="header">
        <h1 class="site-title">☕ Coffee Time</h1>
        <p class="site-desc">Отримання та обробка JSON-даних на PHP</p>
    </header>

    <nav class="top-nav">
        <ul class="nav-menu">
            <li><a href="index.html" class="nav-link">Головна</a></li>
            <li><a href="about.html" class="nav-link">Про нас</a></li>
            <li><a href="menu.html" class="nav-link">Меню</a></li>
            <li><a href="contacts.html" class="nav-link">Контакти</a></li>
            <li><a href="survey.php" class="nav-link">Опитування</a></li>
            <li><a href="api_people.php" class="nav-link">API Таблиця</a></li>
        </ul>
    </nav>

    <div class="layout-main">

        <main class="content">
            <h2 class="section-title">Список людей з JSON API</h2>

            <div class="meta-info">
                <strong>Джерело:</strong> <code><?= htmlspecialchars($fullUrl) ?></code><br>
                <strong>Кількість записів в об'єднаному масиві:</strong> <?= count($people) ?>
            </div>

            <?php if ($errorMsg !== ''): ?>
                <div class="notice-error"><?= htmlspecialchars($errorMsg) ?></div>
            <?php endif; ?>

            <?php if (!empty($people) && !empty($columns)): ?>
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <?php foreach ($columns as $col): ?>
                                    <th><?= htmlspecialchars((string)$col) ?></th>
                                <?php endforeach; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($people as $idx => $person): ?>
                                <tr>
                                    <td><?= $idx + 1 ?></td>
                                    <?php foreach ($columns as $col): ?>
                                        <?php
                                        $cellVal = $person->$col ?? '';
                                        if (is_array($cellVal) || is_object($cellVal)) {
                                            $cellText = json_encode($cellVal, JSON_UNESCAPED_UNICODE);
                                        } else {
                                            $cellText = (string)$cellVal;
                                        }
                                        ?>
                                        <td><?= htmlspecialchars($cellText) ?></td>
                                    <?php endforeach; ?>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php elseif ($errorMsg === ''): ?>
                <p>Записів про людей у відповіді API не знайдено.</p>
            <?php endif; ?>

            <?php if ($rawJson !== ''): ?>
                <details class="raw-json">
                    <summary><strong>Показати сирий JSON</strong></summary>
                    <pre><?= htmlspecialchars($rawJson) ?></pre>
                </details>
            <?php endif; ?>
        </main>

    </div>

    <footer class="footer">
        <p>© 2026 Coffee Time</p>
        <p>Лабораторна робота — робота з JSON та PHP</p>
    </footer>

</body>
</html>
