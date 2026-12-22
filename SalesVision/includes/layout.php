<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

function pageHead(string $title): void
{
    $isAdmin = ($_SESSION['role'] ?? '') === 'admin';
    $isCustomer = ($_SESSION['role'] ?? '') === 'customer';
    $displayName = '';

    if ($isCustomer && !empty($_SESSION['user_id'])) {
        $query = db()->prepare('SELECT display_name, username FROM users WHERE id = ?');
        $query->execute([(int) $_SESSION['user_id']]);
        $user = $query->fetch();
        $displayName = $user ? (string) ($user['display_name'] ?: $user['username']) : 'Профиль';
    }
    ?>
<!doctype html>
<html lang="ru">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> — NEXGEAR</title>
    <link rel="stylesheet" href="/NEXGEAR/assets/css/main.css?v=6">

<link rel="stylesheet" href="/NEXGEAR/assets/css/nexgear.css?v=2"><link rel="stylesheet" href="/NEXGEAR/assets/css/buyer.css?v=1"></head>

<body>
    <div class="topstrip">NEXGEAR <span>/</span> GEAR UP. GAME ON.</div>
    <header class="topbar">
        <a class="brand" href="/NEXGEAR/index.php"><span class="brand-mark">NG</span> NEXGEAR</a>

        <?php if (!$isAdmin): ?>
        <form class="header-search" action="/NEXGEAR/index.php" method="get" role="search">
            <input id="header-search" type="search" name="q" placeholder="Найти игровую периферию..."
                aria-label="Поиск товаров">
            <button type="submit" aria-label="Найти">⌕</button>
        </form>
        <?php endif; ?>

        <nav aria-label="Основное меню">
            <?php if ($isAdmin): ?>
            <a href="/NEXGEAR/admin/index.php">Аналитика</a>
            <a href="/NEXGEAR/admin/products.php">Товары</a>
            <a href="/NEXGEAR/admin/sales.php">Продажи</a> <a href="/NEXGEAR/admin/returns.php">Возвраты</a>
            <?php else: ?>
            <a href="/NEXGEAR/index.php">Каталог</a>
            <a href="/NEXGEAR/cart.php">Корзина (<span
                    id="cart-count"><?= function_exists('cartCount') ? cartCount() : array_sum($_SESSION['cart'] ?? []) ?></span>)</a>
            <?php endif; ?>
        </nav>

        <div class="header-account">
            <?php if ($isAdmin): ?>
            <span class="account-name">Администратор</span>
            <a href="/NEXGEAR/logout.php">Выйти</a>
            <?php elseif ($isCustomer): ?>
            <a class="account-name" title="Личный кабинет" href="/NEXGEAR/account.php"><?= e($displayName) ?></a>
            <a href="/NEXGEAR/logout.php">Выйти</a>
            <?php else: ?>
            <a class="account-name" href="/NEXGEAR/login.php">Войти</a>
            <?php endif; ?>
        </div>
    </header>
    <main class="container">
        <?php
}

function pageFoot(): void
{
    ?>
    </main>
    <footer class="footer">NEXGEAR · учебный проект · игровая периферия и аналитика продаж · <a href="/NEXGEAR/admin/index.php">Администрирование</a></footer>
    <script src="/NEXGEAR/assets/js/main.js?v=8" defer></script>
</body>

</html>
<?php
}


