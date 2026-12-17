<?php
require_once 'config/db.php';
require_once 'modules/auth_module.php';
require_once 'modules/clubs_module.php';
require_once 'modules/apps_module.php';
require_once 'modules/file_module.php';

// Защита страницы: пускаем только роль 'user'
checkRole('user');

$userId = $_SESSION['user_id'];
$error = '';
$success = '';

// Если нажали "Скачать заявление" (Файловый вывод)
if (isset($_GET['download_doc'])) {
    downloadApplicationDoc($pdo, (int)$_GET['download_doc'], $userId);
}

// Обработка отправки формы записи в кружок
if (isset($_POST['submit_app'])) {
    $result = createApplication($pdo, $userId, $_POST['club_id'], $_POST['child_name'], $_POST['child_age']);
    if ($result === true) {
        $success = "Заявка успешно отправлена! Уведомление передано методисту центра.";
    } else {
        $error = $result;
    }
}

// Получаем список всех кружков для выпадающего списка и заявки пользователя
$clubs = getFilteredClubs($pdo);
$myApps = getUserApplications($pdo, $userId);
$selectedClubId = $_GET['club_id'] ?? '';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Личный кабинет — ЦВР «Юность»</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<header>
    <div class="header-inner">
        <a href="index.php" class="logo">ЦВР «Юность» <span>Личный кабинет родителя</span></a>
        <nav>
            <a href="index.php">Каталог кружков</a>
            <span style="margin-left: 15px; color: #64748b; font-size: 14px;"><?= htmlspecialchars($_SESSION['user_name']) ?></span>
            <a href="login.php?logout=1" style="color: #dc2626;">Выход</a>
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

    <!-- Форма подачи заявки -->
    <div class="card">
        <h2 style="margin-bottom: 15px;">Запись ребенка</h2>
        <form method="POST">
            <div class="form-group">
                <label>Выберите кружок или секцию</label>
                <select name="club_id" required>
                    <option value="">-- Выберите из списка --</option>
                    <?php foreach ($clubs as $club): ?>
                        <option value="<?= $club['id'] ?>" <?= $selectedClubId == $club['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($club['title']) ?> (<?= htmlspecialchars($club['branch']) ?>, возраст <?= $club['min_age'] ?>–<?= $club['max_age'] ?> лет, мест: <?= $club['seats'] ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="grid" style="margin-bottom: 0;">
                <div class="form-group">
                    <label>Фамилия, имя и отчество ребенка (при наличии)</label>
                    <input type="text" name="child_name" placeholder="Иванов Максим Сергеевич" required>
                </div>
                <div class="form-group">
                    <label>Возраст ребенка (полных лет)</label>
                    <input type="number" name="child_age" min="4" max="18" placeholder="Например: 8" required>
                </div>
            </div>
            <button type="submit" name="submit_app" class="btn">Отправить заявку</button>
        </form>
    </div>

    <!-- Таблица поданных заявок -->
    <div class="card">
        <h2 style="margin-bottom: 15px;">Мои заявки</h2>
        <?php if (empty($myApps)): ?>
            <p style="color: #64748b;">У вас пока нет поданных заявок.</p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>№</th>
                        <th>Ребенок</th>
                        <th>Кружок и корпус</th>
                        <th>Статус</th>
                        <th>Документ</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($myApps as $app): ?>
                        <tr>
                            <td><?= $app['id'] ?></td>
                            <td><?= htmlspecialchars($app['child_name']) ?> (<?= $app['child_age'] ?> лет)</td>
                            <td>
                                <strong><?= htmlspecialchars($app['club_title']) ?></strong><br>
                                <span style="font-size: 12px; color: #64748b;"><?= htmlspecialchars($app['branch']) ?></span>
                            </td>
                            <td>
                                <?php if ($app['status'] === 'new'): ?>
                                    <span class="badge" style="background: #fef3c7; color: #92400e;">На рассмотрении</span>
                                <?php elseif ($app['status'] === 'approved'): ?>
                                    <span class="badge" style="background: #dcfce7; color: #166534;">Зачислен</span>
                                <?php else: ?>
                                    <span class="badge" style="background: #fee2e2; color: #991b1b;">Отклонена</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="cabinet.php?download_doc=<?= $app['id'] ?>" class="btn btn-outline" style="padding: 6px 12px; font-size: 13px;">Скачать заявление (.txt)</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>

</body>
</html>
