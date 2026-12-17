<?php
require_once __DIR__ . '/monitor_module.php';

// Регистрация нового пользователя с полной валидацией
function registerUser($pdo, $fullName, $login, $phone, $password) {
    $fullName = trim($fullName);
    $login = trim($login);
    $phone = trim($phone);

    if (empty($fullName) || empty($login) || empty($phone) || empty($password)) {
        return "Заполните все обязательные поля.";
    }
    if (!preg_match('/^[а-яА-ЯёЁa-zA-Z\s\-]{3,150}$/u', $fullName)) {
        return "ФИО должно содержать только буквы и не может быть короче 3 символов.";
    }
    if (!preg_match('/^[a-zA-Z0-9_]{3,50}$/', $login)) {
        return "Логин должен состоять из латинских букв, цифр или знака _ (от 3 до 50 символов).";
    }
    if (!preg_match('/^[\+0-9\s\-\(\)]{10,20}$/', $phone)) {
        return "Введите корректный номер телефона (например, +7 999 123-45-67).";
    }
    if (strlen($password) < 6) {
        return "Пароль должен содержать минимум 6 символов.";
    }

    $stmt = $pdo->prepare("SELECT id FROM users WHERE login = ?");
    $stmt->execute([$login]);
    if ($stmt->fetch()) {
        return "Пользователь с таким логином уже существует.";
    }

    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("INSERT INTO users (full_name, login, phone, password, role) VALUES (?, ?, ?, ?, 'user')");
    
    if ($stmt->execute([$fullName, $login, $phone, $hashedPassword])) {
        writeSystemLog('REGISTER', "Зарегистрирован новый пользователь: $login");
        return true;
    }
    return "Ошибка при регистрации.";
}

// Авторизация с защитой от перебора паролей (Brute-force)
function loginUser($pdo, $login, $password) {
    if (isset($_SESSION['lockout_time']) && time() < $_SESSION['lockout_time']) {
        $wait = $_SESSION['lockout_time'] - time();
        return "Слишком много неудачных попыток. Повторите через $wait сек.";
    }

    $stmt = $pdo->prepare("SELECT * FROM users WHERE login = ?");
    $stmt->execute([trim($login)]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['login_attempts'] = 0;
        unset($_SESSION['lockout_time']);
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['full_name'];
        $_SESSION['role'] = $user['role'];
        writeSystemLog('LOGIN_SUCCESS', "Успешный вход пользователя: {$user['login']} (роль: {$user['role']})");
        return true;
    }

    $_SESSION['login_attempts'] = ($_SESSION['login_attempts'] ?? 0) + 1;
    writeSystemLog('LOGIN_FAIL', "Неудачная попытка входа под логином: $login (попытка №{$_SESSION['login_attempts']})");

    if ($_SESSION['login_attempts'] >= 5) {
        $_SESSION['lockout_time'] = time() + 60;
        writeSystemLog('SECURITY_ALERT', "Сработала защита от перебора паролей для логина: $login");
        return "Превышен лимит попыток (5). Вход заблокирован на 60 секунд.";
    }

    return "Неверный логин или пароль.";
}

function logoutUser() {
    writeSystemLog('LOGOUT', "Выход из системы: " . ($_SESSION['user_name'] ?? 'Гость'));
    session_destroy();
    header("Location: index.php");
    exit;
}

function checkRole($requiredRole) {
    if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== $requiredRole) {
        writeSystemLog('ACCESS_DENIED', "Попытка несанкционированного доступа к закрытому разделу ($requiredRole)");
        header("Location: login.php");
        exit;
    }
}
?>

