<?php
// Засекаем время старта генерации страницы
$pageStartTime = microtime(true);

// Функция записи событий в лог-файл мониторинга
function writeSystemLog($event, $details = '') {
    $logDir = __DIR__ . '/../logs';
    if (!is_dir($logDir)) {
        mkdir($logDir, 0777, true);
    }
    $logFile = $logDir . '/system.log';
    $date = date('Y-m-d H:i:s');
    $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    $line = "[$date] [IP: $ip] [$event] $details" . PHP_EOL;
    file_put_contents($logFile, $line, FILE_APPEND);
}

// Функция получения времени генерации страницы в миллисекундах
function getPageLoadTime($startTime) {
    return round((microtime(true) - $startTime) * 1000, 2);
}

// Чтение последних записей из лога для панели администратора
function getRecentLogs($limit = 10) {
    $logFile = __DIR__ . '/../logs/system.log';
    if (!file_exists($logFile)) {
        return [];
    }
    $lines = file($logFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    return array_reverse(array_slice($lines, -$limit));
}
?>
