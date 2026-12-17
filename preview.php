<?php
date_default_timezone_set('Europe/Kyiv');

$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$basePath = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
$jsonUrl = "{$scheme}://{$host}{$basePath}/json.php";

$errorMsg = '';
$rawJson = '';

function fetchJsonContent(string $url, string &$errorOut): ?string
{
    if (ini_get('allow_url_fopen')) {
        $result = @file_get_contents($url);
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
            CURLOPT_TIMEOUT        => 10,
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

    $errorOut = 'Не вдалося отримати JSON: увімкніть allow_url_fopen або розширення cURL.';
    return null;
}

$rawJson = fetchJsonContent($jsonUrl, $errorMsg) ?? '';
$records = [];

if ($rawJson !== '') {
    $decoded = json_decode($rawJson, false);
    if (json_last_error() !== JSON_ERROR_NONE) {
        $errorMsg = 'Помилка декодування JSON: ' . json_last_error_msg();
    } elseif (is_array($decoded)) {
        $records = $decoded;
    }
}
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title>Coffee Time — Перегляд анкет (JSON у таблицю)</title>
    <link rel="stylesheet" href="styles.css">
    <style>
        .table-wrap {
            overflow-x: auto;
            margin: 20px 0;
        }

        .meta-box {
            background-color: #f9f7f3;
            border: 1px solid #e2ddd9;
            border-radius: 6px;
            padding: 12px 16px;
            margin-bottom: 20px;
            font-size: 0.95rem;
        }

        .notice-error {
            background-color: #fdf2f2;
            border-left: 4px solid #b91c1c;
            color: #991b1b;
            padding: 14px 18px;
            border-radius: 6px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>

    <header class="header">
        <h1 class="site-title">☕ Coffee Time</h1>
        <p class="site-desc">Агрегація відповідей анкети у форматі JSON та таблиці</p>
    </header>

    <nav class="top-nav">
        <ul class="nav-menu">
            <li><a href="index.html" class="nav-link">Головна</a></li>
            <li><a href="about.html" class="nav-link">Про нас</a></li>
            <li><a href="menu.html" class="nav-link">Меню</a></li>
            <li><a href="contacts.html" class="nav-link">Контакти</a></li>
            <li><a href="survey.php" class="nav-link">Опитування</a></li>
            <li><a href="preview.php" class="nav-link">Таблиця JSON</a></li>
        </ul>
    </nav>

    <div class="layout-main">

        <main class="content">
            <h2 class="section-title">Відповіді користувачів з <code>json.php</code></h2>

            <div class="meta-box">
                <strong>Джерело JSON:</strong> <a href="json.php" target="_blank"><code><?= htmlspecialchars($jsonUrl) ?></code></a><br>
                <strong>Кількість анкет:</strong> <?= count($records) ?>
            </div>

            <?php if ($errorMsg !== ''): ?>
                <div class="notice-error"><?= htmlspecialchars($errorMsg) ?></div>
            <?php endif; ?>

            <?php if (!empty($records)): ?>
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Дата та час</th>
                                <th>Ім'я</th>
                                <th>Email</th>
                                <th>1. Напій</th>
                                <th>2. Десерти / перекуси</th>
                                <th>3. Частота</th>
                                <th>4. Коментар</th>
                                <th>Файл</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($records as $i => $row): ?>
                                <tr>
                                    <td><?= $i + 1 ?></td>
                                    <td><?= htmlspecialchars((string)($row->submitted_at ?? '')) ?></td>
                                    <td><?= htmlspecialchars((string)($row->name ?? '')) ?></td>
                                    <td><?= htmlspecialchars((string)($row->email ?? '')) ?></td>
                                    <td><?= htmlspecialchars((string)($row->q1 ?? '')) ?></td>
                                    <td><?= htmlspecialchars((string)($row->q2 ?? '')) ?></td>
                                    <td><?= htmlspecialchars((string)($row->q3 ?? '')) ?></td>
                                    <td><?= htmlspecialchars((string)($row->comment ?? '')) ?></td>
                                    <td><code><?= htmlspecialchars((string)($row->file ?? '')) ?></code></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php elseif ($errorMsg === ''): ?>
                <p>Анкети поки що відсутні. Спочатку заповніть форму на <a href="survey.php">сторінці опитування</a>.</p>
            <?php endif; ?>
        </main>

    </div>

    <footer class="footer">
        <p>© 2026 Coffee Time</p>
        <p>Лабораторна робота — обробка JSON у PHP</p>
    </footer>

</body>
</html>
