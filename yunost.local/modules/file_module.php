<?php
require_once __DIR__ . '/notify_module.php';

// 1. ФАЙЛОВЫЙ ВЫВОД (АДМИН): Экспорт списка заявок в CSV
function exportApplicationsCSV($pdo) {
    $sql = "SELECT a.id, u.full_name AS parent_name, u.phone, a.child_name, a.child_age, c.title AS club_title, c.branch, a.status, a.created_at 
            FROM applications a 
            JOIN users u ON a.user_id = u.id 
            JOIN clubs c ON a.club_id = c.id 
            ORDER BY a.id ASC";
    $rows = $pdo->query($sql)->fetchAll();

    // Отдаем заголовки для скачивания файла
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="zayavki_yunost_' . date('Y-m-d') . '.csv"');

    $output = fopen('php://output', 'w');
    // Добавляем BOM, чтобы Excel корректно читал кириллицу
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

    // Заголовки столбцов
    fputcsv($output, ['№ Заявки', 'ФИО Родителя', 'Телефон', 'ФИО Ребенка', 'Возраст', 'Секция', 'Корпус', 'Статус', 'Дата подачи'], ';');

    foreach ($rows as $row) {
        fputcsv($output, $row, ';');
    }
    fclose($output);
    exit;
}

// 2. ФАЙЛОВЫЙ ВЫВОД (ПОЛЬЗОВАТЕЛЬ): Генерация готового заявления на прием
function downloadApplicationDoc($pdo, $appId, $userId) {
    $sql = "SELECT a.*, c.title AS club_title, c.branch, u.full_name AS parent_name, u.phone 
            FROM applications a 
            JOIN clubs c ON a.club_id = c.id 
            JOIN users u ON a.user_id = u.id 
            WHERE a.id = ? AND a.user_id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$appId, $userId]);
    $app = $stmt->fetch();

    if (!$app) {
        die("Заявка не найдена.");
    }

    $text = "Директору МОУ ДО «Центр внешкольной работы «Юность»\n";
    $text .= "г. Комсомольск-на-Амуре\n";
    $text .= "от законного представителя: {$app['parent_name']}\n";
    $text .= "Контактный телефон: {$app['phone']}\n\n";
    $text .= "                    ЗАЯВЛЕНИЕ №{$app['id']}\n\n";
    $text .= "Прошу зачислить моего ребенка, {$app['child_name']} (возраст: {$app['child_age']} лет),\n";
    $text .= "на обучение по дополнительной общеобразовательной программе:\n";
    $text .= "«{$app['club_title']}».\n";
    $text .= "Место проведения занятий (филиал): {$app['branch']}.\n\n";
    $text .= "Дата подачи электронной заявки: " . date('d.m.Y', strtotime($app['created_at'])) . " г.\n";
    $text .= "Подпись родителя: _________________ / {$app['parent_name']} /\n";

    header('Content-Type: text/plain; charset=utf-8');
    header('Content-Disposition: attachment; filename="zayavlenie_' . $app['id'] . '.txt"');
    echo $text;
    exit;
}

// 3. ФАЙЛОВЫЙ ВВОД (АДМИН): Импорт новых кружков из CSV-файла
function importClubsCSV($pdo, $fileTmpPath) {
    if (!file_exists($fileTmpPath)) {
        return "Файл не выбран или не загружен.";
    }

    $handle = fopen($fileTmpPath, "r");
    if (!$handle) {
        return "Не удалось открыть файл.";
    }

    $addedCount = 0;
    $rowNumber = 0;

    // Читаем CSV с разделителем ";"
    while (($data = fgetcsv($handle, 1000, ";")) !== FALSE) {
        $rowNumber++;
        // Пропускаем первую строку (заголовки таблицы)
        if ($rowNumber === 1) continue;

        if (count($data) >= 6) {
            // Конвертируем из Windows-1251 в UTF-8, если файл сохранен из русского Excel
            $title = mb_convert_encoding(trim($data[0]), 'UTF-8', 'UTF-8, Windows-1251');
            $category = mb_convert_encoding(trim($data[1]), 'UTF-8', 'UTF-8, Windows-1251');
            $branch = mb_convert_encoding(trim($data[2]), 'UTF-8', 'UTF-8, Windows-1251');
            $minAge = (int)$data[3];
            $maxAge = (int)$data[4];
            $seats = (int)$data[5];

            if (!empty($title) && $seats > 0) {
                $stmt = $pdo->prepare("INSERT INTO clubs (title, category, branch, min_age, max_age, seats) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([$title, $category, $branch, $minAge, $maxAge, $seats]);
                $addedCount++;
            }
        }
    }
    fclose($handle);

    if ($addedCount > 0) {
        // Обмен сообщениями: уведомляем систему об импорте
        sendModuleMessage($pdo, 'file_module', "Выполнен файловый импорт: добавлено новых секций — $addedCount шт.");
        return true;
    }
    return "Не найдено корректных строк для импорта. Проверьте формат CSV (разделитель точка с запятой).";
}
?>
