<?php
header('Content-Type: application/json; charset=UTF-8');
date_default_timezone_set('Europe/Kyiv');

$surveyDir = __DIR__ . '/survey';
$surveys = [];

if (is_dir($surveyDir)) {
    $files = glob($surveyDir . DIRECTORY_SEPARATOR . '*.txt');
    if ($files !== false) {
        rsort($files);

        foreach ($files as $filePath) {
            $raw = (string)file_get_contents($filePath);
            $normalized = str_replace(["\r\n", "\r"], "\n", $raw);

            $submittedAt = '';
            $name = '';
            $email = '';
            $q1 = '';
            $q2 = '';
            $q3 = '';
            $comment = '';

            if (preg_match('/^Дата та час заповнення:\s*(.+)$/m', $normalized, $m)) {
                $submittedAt = trim($m[1]);
            }
            if (preg_match("/^Ім'я респондента:\s*(.+)$/m", $normalized, $m)) {
                $name = trim($m[1]);
            }
            if (preg_match('/^Email респондента:\s*(.+)$/m', $normalized, $m)) {
                $email = trim($m[1]);
            }
            if (preg_match('/^1\.\s*Улюблений напій з меню:\s*(.+)$/m', $normalized, $m)) {
                $q1 = trim($m[1]);
            }
            if (preg_match('/^2\.\s*Які десерти чи перекуси цікавлять:\s*(.+)$/m', $normalized, $m)) {
                $q2 = trim($m[1]);
            }
            if (preg_match('/^3\.\s*Як часто плануєте відвідувати Coffee Time:\s*(.+)$/m', $normalized, $m)) {
                $q3 = trim($m[1]);
            }
            if (preg_match("/^4\.\s*Побажання та відгуки:\n([\s\S]*?)\n={10,}/m", $normalized, $m)) {
                $comment = trim($m[1]);
            }

            $surveys[] = [
                'file'         => basename($filePath),
                'submitted_at' => $submittedAt,
                'name'         => $name,
                'email'        => $email,
                'q1'           => $q1,
                'q2'           => $q2,
                'q3'           => $q3,
                'comment'      => $comment,
            ];
        }
    }
}

echo json_encode($surveys, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
