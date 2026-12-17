<?php
// Отправка системного сообщения от одного модуля другому
function sendModuleMessage($pdo, $senderModule, $message) {
    $stmt = $pdo->prepare("INSERT INTO notifications (sender_module, message) VALUES (?, ?)");
    return $stmt->execute([$senderModule, $message]);
}

// Получение списка уведомлений для администратора
function getNotifications($pdo) {
    $stmt = $pdo->query("SELECT * FROM notifications ORDER BY created_at DESC LIMIT 15");
    return $stmt->fetchAll();
}

// Пометить все уведомления как прочитанные
function markNotificationsRead($pdo) {
    $pdo->query("UPDATE notifications SET is_read = 1 WHERE is_read = 0");
}
?>
