<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';

$error = '';

// The customer account feature depends on the Stage 6 database migration.
// A failed or skipped migration must not look like a validation failure.
try {
    $userColumnsQuery = db()->query('SHOW COLUMNS FROM users');
    $userColumns = [];

    foreach ($userColumnsQuery->fetchAll() as $column) {
        $userColumns[$column['Field']] = $column;
    }

    foreach (['display_name', 'email', 'phone'] as $field) {
        if (!isset($userColumns[$field])) {
            throw new RuntimeException('Не выполнена SQL-миграция migrate_stage6.sql: нет поля users.' . $field);
        }
    }

    if (!isset($userColumns['role']) || !str_contains($userColumns['role']['Type'], "'customer'")) {
        throw new RuntimeException('Не выполнена SQL-миграция migrate_stage6.sql: в users.role отсутствует customer.');
    }
} catch (RuntimeException $exception) {
    $error = $exception->getMessage();
} catch (PDOException $exception) {
    error_log('SalesVision registration schema check: ' . $exception->getMessage());
    $error = 'Не удалось проверить таблицу пользователей. Проверьте подключение к базе данных.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $error === '') {
    verifyCsrf();

    $name = trim((string) ($_POST['name'] ?? ''));
    $username = trim((string) ($_POST['username'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $phoneInput = trim((string) ($_POST['phone'] ?? ''));
    $phone = preg_replace('/[\s()\-]/', '', $phoneInput);
    $password = (string) ($_POST['password'] ?? '');

    if ($name === '' || strlen($name) > 160 || !preg_match('/^[A-Za-z0-9_]{3,40}$/', $username)) {
        $error = 'Укажите имя и логин длиной 3–40 символов (латиница, цифры, _).';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 180) {
        $error = 'Укажите корректную почту.';
    } elseif ($phone !== '' && !preg_match('/^\+?[1-9][0-9]{9,14}$/D', $phone)) {
        $error = 'Введите корректный номер телефона: 10–15 цифр, например +79991234567.';
    } elseif (strlen($password) < 10) {
        $error = 'Пароль должен содержать не менее 10 символов.';
    } elseif ($password !== (string) ($_POST['confirm_password'] ?? '')) {
        $error = 'Пароли не совпадают.';
    } else {
        try {
            $statement = db()->prepare(
                "INSERT INTO users (username, display_name, email, phone, password_hash, role)
                 VALUES (?, ?, ?, ?, ?, 'customer')"
            );
            $statement->execute([
                $username,
                $name,
                $email,
                $phone !== '' ? $phone : null,
                password_hash($password, PASSWORD_DEFAULT)
            ]);

            logUserIn(['id' => (int) db()->lastInsertId(), 'role' => 'customer']);
            header('Location: /NEXGEAR/account.php');
            exit;
        } catch (PDOException $exception) {
            error_log('SalesVision registration insert failed: ' . $exception->getMessage());
            if ($exception->getCode() === '23000') {
                $error = 'Этот логин, адрес почты или телефон уже зарегистрирован.';
            } else {
                $error = 'Не удалось создать аккаунт. Код SQLSTATE: ' . $exception->getCode() . '. Проверьте журнал PHP.';
            }
        }
    }
}

pageHead('Регистрация');
?>
<section class="form-shell">
    <span class="eyebrow">НОВЫЙ АККАУНТ</span>
    <h1>Регистрация</h1>
    <?php if ($error): ?><p class="alert"><?= e($error) ?></p><?php endif; ?>
    <form class="form" id="registration-form" method="post" action="register.php">
        <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
        <label for="reg-name">Имя</label>
        <input id="reg-name" name="name" maxlength="160" autocomplete="name" required placeholder="Например, Алексей"
            value="<?= e($_POST['name'] ?? '') ?>">

        <label for="reg-username">Логин</label>
        <input id="reg-username" name="username" minlength="3" maxlength="40" pattern="[A-Za-z0-9_]{3,40}"
            autocomplete="username" required title="От 3 до 40 символов: латинские буквы, цифры и подчёркивание"
            placeholder="player_01" value="<?= e($_POST['username'] ?? '') ?>">
        <small class="field-hint">От 3 до 40 символов: латинские буквы, цифры и _</small>

        <label for="reg-email">Электронная почта</label>
        <input id="reg-email" type="email" name="email" maxlength="180" autocomplete="email" required
            placeholder="player@example.com" value="<?= e($_POST['email'] ?? '') ?>">
        <small class="field-hint">Введите действительный формат адреса, например player@example.com.</small>

        <label for="reg-phone">Телефон (необязательно)</label>
        <input id="reg-phone" type="tel" name="phone" autocomplete="tel" inputmode="tel" maxlength="30"
            placeholder="+79991234567" value="<?= e($_POST['phone'] ?? '') ?>">
        <small class="field-hint">От 10 до 15 цифр. Разрешены пробелы, скобки и дефисы.</small>

        <label for="reg-password">Пароль</label>
        <input id="reg-password" type="password" name="password" minlength="10" autocomplete="new-password" required
            placeholder="Не менее 10 символов">
        <small class="field-hint">Минимум 10 символов.</small>

        <label for="reg-confirm-password">Повторите пароль</label>
        <input id="reg-confirm-password" type="password" name="confirm_password" minlength="10"
            autocomplete="new-password" required placeholder="Введите пароль ещё раз">
        <button class="btn" type="submit">Зарегистрироваться</button>
    </form>
</section>
<?php pageFoot(); ?>