<?php
require_once 'config/db.php';
require_once 'modules/monitor_module.php';
require_once 'modules/clubs_module.php';

$branch = $_GET['branch'] ?? '';
$category = $_GET['category'] ?? '';
$age = $_GET['age'] ?? '';

$clubs = getFilteredClubs($pdo, $branch, $category, $age);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Навигатор кружков и секций ЦВР «Юность» — Комсомольск-на-Амуре</title>
    <meta name="description" content="Официальный навигатор детских кружков, спортивных секций и творческих студий МОУ ДО ЦВР Юность в г. Комсомольск-на-Амуре (ул. Вокзальная 80/3 и ул. Комсомольская 34/2). Онлайн-запись.">
    <meta name="keywords" content="ЦВР Юность, кружки Комсомольск-на-Амуре, секции для детей, Вокзальная 80/3, Комсомольская 34/2, дополнительное образование">
    <meta name="robots" content="index, follow">
    <link rel="stylesheet" href="style.css">
</head>
<body>

<header>
    <div class="header-inner">
        <a href="index.php" class="logo">ЦВР «Юность» <span>Навигатор кружков г. Комсомольск-на-Амуре</span></a>
        <nav>
            <a href="index.php">Каталог</a>
            <?php if (isset($_SESSION['user_id'])): ?>
                <?php if ($_SESSION['role'] === 'admin'): ?>
                    <a href="admin.php" class="btn">Панель администратора</a>
                <?php else: ?>
                    <a href="cabinet.php" class="btn">Личный кабинет</a>
                <?php endif; ?>
                <a href="login.php?logout=1" style="color: #dc2626;">Выход</a>
            <?php else: ?>
                <a href="login.php" class="btn">Вход / Регистрация</a>
            <?php endif; ?>
        </nav>
    </div>
</header>

<div class="container">
    <!-- Главный SEO-заголовок страницы (H1) -->
    <div style="margin-bottom: 20px;">
        <h1 style="font-size: 24px; color: #1e293b; margin-bottom: 5px;">Кружки и спортивные секции ЦВР «Юность» в Комсомольске-на-Амуре</h1>
        <p style="font-size: 14px; color: #64748b;">Подберите подходящее объединение в корпусах на ул. Вокзальной, 80/3 и ул. Комсомольской, 34/2 и подайте заявку онлайн.</p>
    </div>

    <!-- Блок фильтрации -->
    <div class="card">
        <h2 style="margin-bottom: 15px; font-size: 18px;">Фильтр поиска</h2>
        <form method="GET" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; align-items: end;">
            <div class="form-group" style="margin-bottom: 0;">
                <label for="branch">Корпус (филиал)</label>
                <select name="branch" id="branch">
                    <option value="">Все корпуса</option>
                    <option value="ул. Вокзальная, 80/3" <?= $branch === 'ул. Вокзальная, 80/3' ? 'selected' : '' ?>>ул. Вокзальная, 80/3</option>
                    <option value="ул. Комсомольская, 34/2" <?= $branch === 'ул. Комсомольская, 34/2' ? 'selected' : '' ?>>ул. Комсомольская, 34/2</option>
                </select>
            </div>
            <div class="form-group" style="margin-bottom: 0;">
                <label for="category">Направление</label>
                <select name="category" id="category">
                    <option value="">Все направления</option>
                    <option value="Творчество" <?= $category === 'Творчество' ? 'selected' : '' ?>>Творчество</option>
                    <option value="Спорт" <?= $category === 'Спорт' ? 'selected' : '' ?>>Спорт</option>
                    <option value="Языки" <?= $category === 'Языки' ? 'selected' : '' ?>>Языки</option>
                </select>
            </div>
            <div class="form-group" style="margin-bottom: 0;">
                <label for="age">Возраст ребенка (лет)</label>
                <input type="number" name="age" id="age" min="4" max="18" placeholder="Например: 9" value="<?= htmlspecialchars($age) ?>">
            </div>
            <div style="display: flex; gap: 10px;">
                <button type="submit" class="btn" style="width: 100%;">Найти</button>
                <a href="index.php" class="btn btn-outline">Сбросить</a>
            </div>
        </form>
    </div>
    <!-- Каталог кружков -->
    <h2 style="margin-bottom: 15px; font-size: 18px;">Доступные объединения (<?= count($clubs) ?>)</h2>

    <?php if (empty($clubs)): ?>
        <div class="card">
            <p>По выбранным параметрам кружки не найдены. Попробуйте изменить условия поиска.</p>
        </div>
    <?php else: ?>
        <div class="grid">
            <?php foreach ($clubs as $club): ?>
                <div class="card" style="display: flex; flex-direction: column; justify-content: space-between;">
                    <div>
                        <span class="badge"><?= htmlspecialchars($club['category']) ?></span>
                        <h3 style="margin-bottom: 10px; font-size: 18px;"><?= htmlspecialchars($club['title']) ?></h3>
                        <p style="font-size: 14px; color: #475569; margin-bottom: 6px;">
                            <strong>Адрес:</strong> <?= htmlspecialchars($club['branch']) ?>
                        </p>
                        <p style="font-size: 14px; color: #475569; margin-bottom: 6px;">
                            <strong>Возраст:</strong> от <?= $club['min_age'] ?> до <?= $club['max_age'] ?> лет
                        </p>
                        <p style="font-size: 14px; color: <?= $club['seats'] > 0 ? '#16a34a' : '#dc2626' ?>; margin-bottom: 15px;">
                            <strong>Свободных мест:</strong> <?= $club['seats'] ?>
                        </p>
                    </div>

                    <div>
                        <?php if ($club['seats'] <= 0): ?>
                            <button class="btn" style="background: #94a3b8; cursor: not-allowed; width: 100%;" disabled>Мест нет</button>
                        <?php elseif (isset($_SESSION['user_id']) && $_SESSION['role'] === 'user'): ?>
                            <a href="cabinet.php?club_id=<?= $club['id'] ?>" class="btn" style="width: 100%; text-align: center;">Записать ребенка</a>
                        <?php elseif (!isset($_SESSION['user_id'])): ?>
                            <a href="login.php" class="btn btn-outline" style="width: 100%; text-align: center;">Войдите, чтобы записаться</a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<footer style="text-align: center; padding: 20px; color: #64748b; font-size: 13px; border-top: 1px solid #e2e8f0; margin-top: 30px;">
    <p>МОУ ДО «Центр внешкольной работы «Юность», г. Комсомольск-на-Амуре</p>
    <p style="font-size: 11px; margin-top: 5px;">Мониторинг производительности: страница сформирована за <strong><?= getPageLoadTime($pageStartTime) ?> мс</strong></p>
</footer>

</body>
</html>
