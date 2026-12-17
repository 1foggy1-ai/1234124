<?php
require_once __DIR__ . '/notify_module.php';

// Создание новой заявки на запись
function createApplication($pdo, $userId, $clubId, $childName, $childAge) {
    $childName = trim($childName);
    $childAge = (int)$childAge;

    if (empty($childName) || $childAge <= 0) {
        return "Укажите корректное ФИО и возраст ребенка.";
    }

    // Проверяем информацию о кружке
    $stmt = $pdo->prepare("SELECT * FROM clubs WHERE id = ?");
    $stmt->execute([$clubId]);
    $club = $stmt->fetch();

    if (!$club) {
        return "Выбранная секция не найдена.";
    }
    if ($club['seats'] <= 0) {
        return "К сожалению, в этой группе закончились свободные места.";
    }
    if ($childAge < $club['min_age'] || $childAge > $club['max_age']) {
        return "Возраст ребенка ($childAge лет) не подходит для этой секции (допустимо: {$club['min_age']}–{$club['max_age']} лет).";
    }

    // Сохраняем заявку
    $stmt = $pdo->prepare("INSERT INTO applications (user_id, club_id, child_name, child_age) VALUES (?, ?, ?, ?)");
    $stmt->execute([$userId, $clubId, $childName, $childAge]);
    $appId = $pdo->lastInsertId();

    // Уменьшаем количество свободных мест на 1
    $pdo->prepare("UPDATE clubs SET seats = seats - 1 WHERE id = ?")->execute([$clubId]);

    // ОБМЕН СООБЩЕНИЯМИ МЕЖДУ МОДУЛЯМИ: передаем сигнал в модуль уведомлений
    $msg = "Новая заявка №$appId: ребенок $childName ($childAge лет) записан в секцию «{$club['title']}» ({$club['branch']}).";
    sendModuleMessage($pdo, 'apps_module', $msg);

    return true;
}

// Заявки конкретного пользователя (для личного кабинета)
function getUserApplications($pdo, $userId) {
    $sql = "SELECT a.*, c.title AS club_title, c.branch, c.category 
            FROM applications a 
            JOIN clubs c ON a.club_id = c.id 
            WHERE a.user_id = ? 
            ORDER BY a.created_at DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
}

// Все заявки с данными родителей (для админки)
function getAllApplications($pdo) {
    $sql = "SELECT a.*, c.title AS club_title, c.branch, u.full_name AS parent_name, u.phone 
            FROM applications a 
            JOIN clubs c ON a.club_id = c.id 
            JOIN users u ON a.user_id = u.id 
            ORDER BY a.created_at DESC";
    return $pdo->query($sql)->fetchAll();
}

// Смена статуса заявки (одобрить / отклонить)
function updateApplicationStatus($pdo, $appId, $status) {
    $stmt = $pdo->prepare("UPDATE applications SET status = ? WHERE id = ?");
    return $stmt->execute([$status, (int)$appId]);
}
?>
