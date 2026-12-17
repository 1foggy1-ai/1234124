<?php
require_once 'config/db.php';
require_once 'modules/auth_module.php';
require_once 'modules/clubs_module.php';
require_once 'modules/apps_module.php';
require_once 'modules/notify_module.php';
require_once 'modules/file_module.php';
require_once 'modules/monitor_module.php';

// Защита страницы: пускаем только роль 'admin'
checkRole('admin');

$error = '';
$success = '';

// Скачивание файла журнала мониторинга и безопасности (техническая отчётность)
if (isset($_GET['download_log'])) {
    $logFile = __DIR__ . '/logs/system.log';
    if (file_exists($logFile)) {
        header('Content-Type: text/plain; charset=utf-8');
        header('Content-Disposition: attachment; filename="monitoring_report_' . date('Y-m-d') . '.log"');
        readfile($logFile);
        exit;
    }
}

// 1. ФАЙЛОВЫЙ ВЫВОД: Экспорт заявок в CSV
if (isset($_GET['export_csv'])) {
    exportApplicationsCSV($pdo);
}

// 2. Смена статуса заявки
if (isset($_GET['app_id']) && isset($_GET['status'])) {
    updateApplicationStatus($pdo, $_GET['app_id'], $_GET['status']);
    $success = "Статус заявки №" . (int)$_GET['app_id'] . " обновлен.";
}

// 3. Добавление нового кружка вручную
if (isset($_POST['add_club_btn'])) {
    if (addClub($pdo, $_POST['title'], $_POST['category'], $_POST['branch'], $_POST['min_age'], $_POST['max_age'], $_POST['seats'])) {
        $success = "Новая секция успешно добавлена в каталог!";
    } else {
        $error = "Ошибка валидации: проверьте название, возраст (от 3 до 18) и количество мест.";
    }
}

// 4. Удаление кружка
if (isset($_GET['delete_club'])) {
    deleteClub($pdo, $_GET['delete_club']);
    $success = "Секция удалена из каталога.";
}

// 5. ФАЙЛОВЫЙ ВВОД: Импорт кружков из CSV-файла
if (isset($_POST['import_csv_btn']) && isset($_FILES['csv_file'])) {
    $res = importClubsCSV($pdo, $_FILES['csv_file']['tmp_name']);
    if ($res === true) {
        $success = "Секции успешно импортированы из файла!";
    } else {
        $error = $res;
    }
}

// Загружаем данные для отображения и помечаем уведомления прочитанными
$notifications = getNotifications($pdo);
markNotificationsRead($pdo);
$applications = getAllApplications($pdo);
$clubs = getFilteredClubs($pdo);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Панель администратора — ЦВР «Юность»</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<header>
    <div class="header-inner">
        <a href="index.php" class="logo">ЦВР «Юность» <span>Панель методиста / администратора</span></a>
        <nav>
            <a href="index.php">На сайт</a>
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

    <!-- Блок 1: Межмодульные уведомления -->
    <div class="card">
        <h2 style="margin-bottom: 10px;">Системные уведомления (обмен сообщениями модулей)</h2>
        <?php if (empty($notifications)): ?>
            <p style="color: #64748b; font-size: 14px;">Новых системных сообщений нет.</p>
        <?php else: ?>
            <ul style="list-style: none; max-height: 160px; overflow-y: auto;">
                <?php foreach ($notifications as $note): ?>
                    <li style="padding: 8px 0; border-bottom: 1px solid #f1f5f9; font-size: 14px;">
                        <span class="badge" style="margin-bottom: 0; margin-right: 8px;"><?= htmlspecialchars($note['sender_module']) ?></span>
                        <?= htmlspecialchars($note['message']) ?>
                        <span style="color: #94a3b8; font-size: 12px; margin-left: 8px;"><?= $note['created_at'] ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>

    <!-- Блок 2: Заявки на зачисление и экспорт -->
    <div class="card">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
            <h2>Поступившие заявки (<?= count($applications) ?>)</h2>
            <a href="admin.php?export_csv=1" class="btn btn-success">Выгрузить в CSV (Excel)</a>
        </div>
        <?php if (empty($applications)): ?>
            <p style="color: #64748b;">Заявок пока нет.</p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>№</th>
                        <th>Ребенок</th>
                        <th>Родитель и телефон</th>
                        <th>Секция и корпус</th>
                        <th>Статус</th>
                        <th>Действия</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($applications as $app): ?>
                        <tr>
                            <td><?= $app['id'] ?></td>
                            <td><?= htmlspecialchars($app['child_name']) ?> (<?= $app['child_age'] ?> л.)</td>
                            <td><?= htmlspecialchars($app['parent_name']) ?><br><small><?= htmlspecialchars($app['phone']) ?></small></td>
                            <td><?= htmlspecialchars($app['club_title']) ?><br><small><?= htmlspecialchars($app['branch']) ?></small></td>
                            <td>
                                <?php if ($app['status'] === 'new'): ?>
                                    <span class="badge" style="background: #fef3c7; color: #92400e;">Новая</span>
                                <?php elseif ($app['status'] === 'approved'): ?>
                                    <span class="badge" style="background: #dcfce7; color: #166534;">Одобрена</span>
                                <?php else: ?>
                                    <span class="badge" style="background: #fee2e2; color: #991b1b;">Отклонена</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="admin.php?app_id=<?= $app['id'] ?>&status=approved" style="color: #16a34a; margin-right: 10px; font-size: 13px;">Одобрить</a>
                                <a href="admin.php?app_id=<?= $app['id'] ?>&status=rejected" style="color: #dc2626; font-size: 13px;">Отклонить</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
    <!-- Блок 3: Добавление секций вручную и импорт из CSV -->
    <div class="grid">
        <div class="card">
            <h2 style="margin-bottom: 15px;">Добавить новую секцию</h2>
            <form method="POST">
                <div class="form-group">
                    <label>Название объединения</label>
                    <input type="text" name="title" placeholder="Например: Робототехника" required>
                </div>
                <div class="form-group">
                    <label>Направление</label>
                    <select name="category">
                        <option value="Творчество">Творчество</option>
                        <option value="Спорт">Спорт</option>
                        <option value="Языки">Языки</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Корпус</label>
                    <select name="branch">
                        <option value="ул. Вокзальная, 80/3">ул. Вокзальная, 80/3</option>
                        <option value="ул. Комсомольская, 34/2">ул. Комсомольская, 34/2</option>
                    </select>
                </div>
                <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px;">
                    <div class="form-group">
                        <label style="white-space: nowrap;">Мин. возраст</label>
                        <input type="number" name="min_age" value="6" required>
                    </div>
                    <div class="form-group">
                        <label style="white-space: nowrap;">Макс. возраст</label>
                        <input type="number" name="max_age" value="16" required>
                    </div>
                    <div class="form-group">
                        <label style="white-space: nowrap;">Кол-во мест</label>
                        <input type="number" name="seats" value="15" required>
                    </div>
                </div>
                <button type="submit" name="add_club_btn" class="btn">Добавить секцию</button>
            </form>
        </div>

        <div class="card">
            <h2 style="margin-bottom: 15px;">Импорт из CSV-файла</h2>
            <p style="font-size: 13px; color: #64748b; margin-bottom: 15px;">
                Загрузите CSV-файл (разделитель точка с запятой) со столбцами:<br>
                <code style="word-break: break-all; display: inline-block; margin-top: 5px; background: #f1f5f9; padding: 4px 8px; border-radius: 4px;">Название;Направление;Корпус;Мин_возраст;Макс_возраст;Места</code>
            </p>
            <form method="POST" enctype="multipart/form-data">
                <div class="form-group">
                    <label>Выберите файл (.csv)</label>
                    <input type="file" name="csv_file" accept=".csv" required>
                </div>
                <button type="submit" name="import_csv_btn" class="btn btn-outline">Загрузить и импортировать</button>
            </form>
        </div>
    </div>

    <!-- Блок 4: Управление существующими кружками -->
    <div class="card">
        <h2 style="margin-bottom: 15px;">Список кружков в каталоге (<?= count($clubs) ?>)</h2>
        <table>
            <thead>
                <tr>
                    <th>Название</th>
                    <th>Направление</th>
                    <th>Корпус</th>
                    <th>Возраст</th>
                    <th>Мест</th>
                    <th>Действие</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($clubs as $club): ?>
                    <tr>
                        <td><?= htmlspecialchars($club['title']) ?></td>
                        <td><?= htmlspecialchars($club['category']) ?></td>
                        <td><?= htmlspecialchars($club['branch']) ?></td>
                        <td><?= $club['min_age'] ?>–<?= $club['max_age'] ?> лет</td>
                        <td><?= $club['seats'] ?></td>
                        <td>
                            <a href="admin.php?delete_club=<?= $club['id'] ?>" style="color: #dc2626; font-size: 13px;" onclick="return confirm('Удалить кружок?')">Удалить</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- Блок 5: Система мониторинга производительности и безопасности -->
    <div class="card">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
            <h2>Мониторинг системы и журнал безопасности</h2>
            <a href="admin.php?download_log=1" class="btn btn-outline">Скачать отчёт (.log)</a>
        </div>
        <p style="font-size: 13px; color: #64748b; margin-bottom: 12px;">
            Текущее время генерации панели управления: <strong><?= getPageLoadTime($pageStartTime) ?> мс</strong> | Статус БД: <span style="color: #16a34a; font-weight: 600;">Активно (PDO MySQL)</span>
        </p>
        <?php $logs = getRecentLogs(10); ?>
        <?php if (empty($logs)): ?>
            <p style="color: #64748b; font-size: 14px;">Журнал событий пока пуст.</p>
        <?php else: ?>
            <div style="background: #1e293b; color: #e2e8f0; padding: 12px; border-radius: 6px; font-family: monospace; font-size: 12px; max-height: 180px; overflow-y: auto;">
                <?php foreach ($logs as $logLine): ?>
                    <div style="margin-bottom: 4px;"><?= htmlspecialchars($logLine) ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

</body>
</html>

