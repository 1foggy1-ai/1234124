<?php
// Получение кружков с учетом фильтров (филиал, направление, возраст)
function getFilteredClubs($pdo, $branch = '', $category = '', $age = '') {
    $sql = "SELECT * FROM clubs WHERE 1=1";
    $params = [];

    if (!empty($branch)) {
        $sql .= " AND branch = ?";
        $params[] = $branch;
    }
    if (!empty($category)) {
        $sql .= " AND category = ?";
        $params[] = $category;
    }
    if (!empty($age)) {
        $sql .= " AND min_age <= ? AND max_age >= ?";
        $params[] = (int)$age;
        $params[] = (int)$age;
    }

    $sql .= " ORDER BY id DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

// Добавление нового кружка с валидацией (для админа)
function addClub($pdo, $title, $category, $branch, $minAge, $maxAge, $seats) {
    $title = trim($title);
    $minAge = (int)$minAge;
    $maxAge = (int)$maxAge;
    $seats = (int)$seats;

    if (empty($title) || $minAge < 3 || $maxAge > 18 || $minAge > $maxAge || $seats <= 0) {
        return false;
    }

    $stmt = $pdo->prepare("INSERT INTO clubs (title, category, branch, min_age, max_age, seats) VALUES (?, ?, ?, ?, ?, ?)");
    return $stmt->execute([$title, $category, $branch, $minAge, $maxAge, $seats]);
}

// Удаление кружка (для админа)
function deleteClub($pdo, $clubId) {
    $stmt = $pdo->prepare("DELETE FROM clubs WHERE id = ?");
    return $stmt->execute([(int)$clubId]);
}
?>

