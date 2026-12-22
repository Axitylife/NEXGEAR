<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';

if (($_SESSION['role'] ?? '') === 'customer') {
    header('Location: /NEXGEAR/account.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $identity = trim((string) ($_POST['identity'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    $query = db()->prepare(
        "SELECT id, password_hash, role FROM users
         WHERE role = 'customer' AND (username = ? OR email = ? OR phone = ?)
         LIMIT 1"
    );
    $query->execute([$identity, $identity, $identity]);
    $user = $query->fetch();

    if ($user && password_verify($password, $user['password_hash'])) {
        logUserIn($user);
        header('Location: /NEXGEAR/account.php');
        exit;
    }

    $error = 'Неверные данные для входа.';
}

pageHead('Вход в аккаунт');
?>
<section class="form-shell">
    <span class="eyebrow">АККАУНТ ИГРОКА</span>
    <h1>Вход в аккаунт</h1>
    <p class="muted">История заказов и избранные аксессуары — в одном месте.</p>
    <?php if ($error): ?><p class="alert"><?= e($error) ?></p><?php endif; ?>
    <form class="form" method="post">
        <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
        <label>Логин, почта или телефон<input name="identity" autocomplete="username" required></label>
        <label>Пароль<input type="password" name="password" autocomplete="current-password" required></label>
        <button class="btn" type="submit">Войти</button>
    </form>
    <p><a href="/NEXGEAR/register.php">Создать аккаунт</a></p>
    <p><a href="/NEXGEAR/forgot_password.php">Забыли пароль?</a></p>
</section>
<?php pageFoot(); ?>