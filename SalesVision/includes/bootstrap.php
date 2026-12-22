<?php
declare(strict_types=1);
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start(['cookie_httponly'=>true,'cookie_samesite'=>'Lax','use_strict_mode'=>true]);
}
require_once dirname(__DIR__) . '/config/database.php';
function e(?string $value): string { return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function csrfToken(): string { if (empty($_SESSION['csrf'])) $_SESSION['csrf']=bin2hex(random_bytes(32)); return $_SESSION['csrf']; }
function verifyCsrf(): void { if (!hash_equals(csrfToken(), (string)($_POST['csrf'] ?? ''))) { http_response_code(403); exit('Некорректный CSRF-токен.'); } }
function requireAdmin(): void { if (($_SESSION['role'] ?? '') !== 'admin') { header('Location: /NEXGEAR/admin/login.php'); exit; } }
function money($value): string { return number_format((float)$value, 2, ',', ' ') . ' ₽'; }
function dateBounds(string $period, ?string $from = null, ?string $to = null): array {
    $today = new DateTimeImmutable('today');
    $end = $today->modify('+1 day');
    switch ($period) {
        case '1d': $start=$today; $grain='hour'; break;
        case '7d': $start=$today->modify('-6 days'); $grain='day'; break;
        case '30d': $start=$today->modify('-29 days'); $grain='day'; break;
        case '1y': $start=$today->modify('-1 year')->modify('+1 day'); $grain='month'; break;
        case '5y': $start=$today->modify('-5 years')->modify('+1 day'); $grain='year'; break;
        case 'custom':
            $parse=static function (?string $s): DateTimeImmutable {
                if (!is_string($s) || !preg_match('/^\d{4}-\d{2}-\d{2}$/D', $s)) throw new InvalidArgumentException('Неверный формат даты');
                $d=DateTimeImmutable::createFromFormat('!Y-m-d', $s);
                if (!$d || $d->format('Y-m-d')!==$s) throw new InvalidArgumentException('Недопустимая дата');
                return $d;
            };
            $start=$parse($from); $last=$parse($to);
            if ($start>$last) throw new InvalidArgumentException('Начальная дата позже конечной');
            $end=$last->modify('+1 day');
            $days=(int)$start->diff($end)->days;
            $grain=$days<=2?'hour':($days<=62?'day':($days<=730?'month':'year'));
            break;
        default: throw new InvalidArgumentException('Неизвестный период');
    }
    return [$start->format('Y-m-d H:i:s'),$end->format('Y-m-d H:i:s'),$grain];
}