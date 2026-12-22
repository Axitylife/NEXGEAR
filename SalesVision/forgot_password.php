<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';

$demoUrl = '';
$notice = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $identity = trim((string) ($_POST['identity'] ?? ''));
    $query = db()->prepare(
        "SELECT id FROM users WHERE role = 'customer' AND (email = ? OR phone = ?) LIMIT 1"
    );
    $query->execute([$identity, $identity]);
    $user = $query->fetch();
    $notice = 'Если аккаунт найден, запрос на восстановление создан.';

    if ($user) {
        $token = bin2hex(random_bytes(32));
        $statement = db()->prepare(
            'INSERT INTO password_resets (user_id, token_hash, expires_at)
             VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 20 MINUTE))'
        );
        $statement->execute([$user['id'], hash('sha256', $token)]);

        // Explicit local-development mode only. Never display reset links on a public deployment.
        $isLocalHost = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
        if ($isLocalHost) {
            $demoUrl = '/NEXGEAR/reset_password.php?token=' . urlencode($token);
        }
    }
}

pageHead('Восстановление пароля');
?>
<section class="form-shell">
    <h1>Восстановление пароля</h1>
    <p class="muted">Введите почту или телефон аккаунта.</p>
    <?php if ($notice): ?><p class="notice"><?= e($notice) ?></p><?php endif; ?>
    <?php if ($demoUrl): ?>
    <p class="notice">Локальный учебный режим: <a href="<?= e($demoUrl) ?>">открыть ссылку восстановления</a>.</p>
    <?php endif; ?>
    <form class="form" method="post">
        <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
        <label>Почта или телефон<input name="identity" required></label>
        <button class="btn" type="submit">Восстановить пароль</button>
    </form>
    <p class="muted">В этом локальном проекте email и SMS не отправляются. Для реальной доставки нужен SMTP или
        SMS-сервис.</p>
</section>
<?php pageFoot(); ?>