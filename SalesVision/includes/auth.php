<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

function currentUser(): ?array
{
    $id = (int) ($_SESSION['user_id'] ?? 0);
    if ($id === 0) {
        return null;
    }

    $query = db()->prepare('SELECT id, username, display_name, email, phone, role FROM users WHERE id = ?');
    $query->execute([$id]);
    return $query->fetch() ?: null;
}

function requireCustomer(): array
{
    $user = currentUser();
    if (!$user || $user['role'] !== 'customer') {
        header('Location: /NEXGEAR/login.php');
        exit;
    }

    return $user;
}

function logUserIn(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['role'] = $user['role'];
}

function userDisplayName(array $user): string
{
    return (string) ($user['display_name'] ?: $user['username']);
}