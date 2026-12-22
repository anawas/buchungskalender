<?php

declare(strict_types=1);

function config_value(string $section, ?string $key = null): mixed
{
    global $config;

    if ($key === null) {
        return $config[$section] ?? null;
    }

    return $config[$section][$key] ?? null;
}

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $action = 'dashboard', array $params = []): string
{
    $query = array_merge(['action' => $action], $params);
    return 'index.php?' . http_build_query($query);
}

function redirect_to(string $action = 'dashboard', array $params = []): never
{
    header('Location: ' . url($action, $params));
    exit;
}

function set_flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function flashes(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);

    return $messages;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        http_response_code(419);
        exit('Die Sitzung ist abgelaufen. Bitte laden Sie die Seite neu.');
    }
}

function current_user(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }

    return Auth::findById((int) $_SESSION['user_id']);
}

function require_login(): array
{
    $user = current_user();
    if ($user === null) {
        set_flash('error', 'Bitte melden Sie sich zuerst an.');
        redirect_to('login');
    }

    return $user;
}

function require_admin(): array
{
    $user = require_login();
    if (($user['role'] ?? '') !== 'admin') {
        http_response_code(403);
        exit('Zugriff verweigert.');
    }

    return $user;
}

function parse_booking_date(string $value, string $fieldName): DateTimeImmutable
{
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    if (!$date || $date->format('Y-m-d') !== $value) {
        throw new InvalidArgumentException($fieldName . ' muss ein gültiges Datum sein.');
    }

    return $date;
}

function month_parameter(): DateTimeImmutable
{
    $month = $_GET['month'] ?? date('Y-m');
    if (!is_string($month) || !preg_match('/^\d{4}-\d{2}$/', $month)) {
        return new DateTimeImmutable('first day of this month');
    }

    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $month . '-01');

    return $date ?: new DateTimeImmutable('first day of this month');
}

function format_date_de(string $date): string
{
    return (new DateTimeImmutable($date))->format('d.m.Y');
}

function format_month_de(DateTimeInterface $month): string
{
    $names = [
        1 => 'Januar', 'Februar', 'März', 'April', 'Mai', 'Juni',
        'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember',
    ];

    return $names[(int) $month->format('n')] . ' ' . $month->format('Y');
}

function role_label_de(string $role): string
{
    return $role === 'admin' ? 'Administrator' : 'Benutzer';
}

function status_label_de(string $status): string
{
    return match ($status) {
        'approved' => 'Freigegeben',
        'pending' => 'Wartet auf Freigabe',
        'rejected' => 'Abgelehnt',
        default => $status,
    };
}

function calendar_date_link(string $date): string
{
    $month = (new DateTimeImmutable($date))->format('Y-m');
    $href = url('dashboard', ['month' => $month]) . '#kalender';

    return '<a href="' . e($href) . '" title="Im Kalender anzeigen">' . e(format_date_de($date)) . '</a>';
}
