<?php
require_once 'config/db.php';
require_once 'modules/auth_module.php';

if (isset($_GET['logout'])) {
    logoutUser();
}

$error = '';
$success = '';

// Обработка формы ВХОДА
if (isset($_POST['login_btn'])) {
    $result = loginUser($pdo, $_POST['login'], $_POST['password']);
    if ($result === true) {
        if ($_SESSION['role'] === 'admin') {
            header("Location: admin.php");
        } else {
            header("Location: cabinet.php");
        }
        exit;
    } else {
        $error = $result;
    }
}

// Обработка формы РЕГИСТРАЦИИ
if (isset($_POST['register_btn'])) {
    if (!isset($_POST['agree_152fz'])) {
        $error = "Необходимо дать согласие на обработку персональных данных.";
    } else {
        $result = registerUser($pdo, $_POST['full_name'], $_POST['login'], $_POST['phone'], $_POST['password']);
        if ($result === true) {
            $success = "Регистрация прошла успешно! Теперь вы можете войти по своему логину.";
        } else {
            $error = $result;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Вход и регистрация — ЦВР «Юность»</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<header>
    <div class="header-inner">
        <a href="index.php" class="logo">ЦВР «Юность» <span>Навигатор кружков г. Комсомольск-на-Амуре</span></a>
        <nav>
            <a href="index.php">Каталог кружков</a>
        </nav>
    </div>
</header>

<div class="container">
    <?php if ($error): ?>
        <div class="alert"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
        <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <div class="grid">
        <!-- Форма входа -->
        <div class="card">
            <h2 style="margin-bottom: 15px;">Вход в систему</h2>
            <form method="POST">
                <div class="form-group">
                    <label>Логин</label>
                    <input type="text" name="login" placeholder="Введите ваш логин" required>
                </div>
                <div class="form-group">
                    <label>Пароль</label>
                    <input type="password" name="password" required>
                </div>
                <button type="submit" name="login_btn" class="btn">Войти</button>
            </form>
        </div>

        <!-- Форма регистрации -->
        <div class="card">
            <h2 style="margin-bottom: 15px;">Регистрация родителя</h2>
            <form method="POST">
                <div class="form-group">
                    <label>ФИО родителя</label>
                    <input type="text" name="full_name" placeholder="Иванова Анна Сергеевна" required>
                </div>
                <div class="form-group">
                    <label>Придумайте логин</label>
                    <input type="text" name="login" placeholder="ivanova_as" required>
                </div>
                <div class="form-group">
                    <label>Контактный телефон (для связи методиста)</label>
                    <input type="text" name="phone" placeholder="+7 (999) 123-45-67" required>
                </div>
                <div class="form-group">
                    <label>Придумайте пароль</label>
                    <input type="password" name="password" required>
                </div>
                <div class="form-group" style="display: flex; align-items: flex-start; gap: 10px;">
                    <input type="checkbox" name="agree_152fz" id="agree" style="width: auto; margin-top: 4px;" required>
                    <label for="agree" style="font-size: 12px; font-weight: 400; color: #475569;">
                        Я даю согласие на обработку персональных данных в соответствии с ФЗ-152 «О персональных данных».
                    </label>
                </div>
                <button type="submit" name="register_btn" class="btn btn-outline">Зарегистрироваться</button>
            </form>
        </div>
    </div>
</div>

</body>
</html>

