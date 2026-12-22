<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';

$token = (string) ($_POST['token'] ?? $_GET['token'] ?? '');
$error = '';
$success = false;
$record = null;

if (preg_match('/^[a-f0-9]{64}$/', $token)) {
    $statement = db()->prepare(
        'SELECT id, user_id FROM password_resets
         WHERE token_hash = ? AND used_at IS NULL AND expires_at > NOW() LIMIT 1'
    );
    $statement->execute([hash('sha256', $token)]);
    $record = $statement->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $password = (string) ($_POST['password'] ?? '');
    if (!$record) {
        $error = 'Ссылка недействительна или срок её действия истёк.';
    } elseif (strlen($password) < 10) {
        $error = 'Пароль должен содержать не менее 10 символов.';
    } elseif ($password !== (string) ($_POST['confirm_password'] ?? '')) {
        $error = 'Пароли не совпадают.';
    } else {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $lock = $pdo->prepare(
                'SELECT id, user_id FROM password_resets
                 WHERE id = ? AND used_at IS NULL AND expires_at > NOW() FOR UPDATE'
            );
            $lock->execute([$record['id']]);
            $valid = $lock->fetch();
            if (!$valid) {
                throw new RuntimeException('Ссылка уже использована.');
            }
            $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
                ->execute([password_hash($password, PASSWORD_DEFAULT), $valid['user_id']]);
            $pdo->prepare('UPDATE password_resets SET used_at = NOW() WHERE user_id = ? AND used_at IS NULL')
                ->execute([$valid['user_id']]);
            $pdo->commit();
            $success = true;
        } catch (Throwable $exception) {
            $pdo->rollBack();
            $error = 'Не удалось сменить пароль. Запросите новую ссылку.';
        }
    }
}

pageHead('Новый пароль');
?>
<section class="form-shell">
    <h1>Новый пароль</h1>
    <?php if ($error): ?><p class="alert"><?= e($error) ?></p><?php endif; ?>
    <?php if ($success): ?>
    <p class="notice">Пароль изменён. <a href="/NEXGEAR/login.php">Войти в аккаунт</a>.</p>
    <?php elseif ($record): ?>
    <form method="post" class="form">
        <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
        <input type="hidden" name="token" value="<?= e($token) ?>">
        <label>Новый пароль<input type="password" name="password" minlength="10" required></label>
        <label>Повтор пароля<input type="password" name="confirm_password" minlength="10" required></label>
        <button class="btn" type="submit">Сохранить пароль</button>
    </form>
    <?php else: ?>
    <p>Ссылка недействительна или срок её действия истёк.</p>
    <a href="/NEXGEAR/forgot_password.php">Запросить новую</a>
    <?php endif; ?>
</section>
<?php pageFoot(); ?>