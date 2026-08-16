<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "Dieses Skript darf nur auf der Kommandozeile ausgefuehrt werden.\n");
    exit(1);
}

$email = $argv[1] ?? '';
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Aufruf: php scripts/create-admin.php <admin-email>\n");
    exit(1);
}

$password = '';
if (function_exists('shell_exec') && stripos(PHP_OS_FAMILY, 'Windows') === false) {
    fwrite(STDOUT, 'Admin-Passwort: ');
    shell_exec('stty -echo');
    $password = trim((string) fgets(STDIN));
    shell_exec('stty echo');
    fwrite(STDOUT, "\n");
} else {
    fwrite(STDOUT, 'Admin-Passwort: ');
    $password = trim((string) fgets(STDIN));
}

if (strlen($password) < 8) {
    fwrite(STDERR, "Das Passwort muss mindestens 8 Zeichen lang sein.\n");
    exit(1);
}

$pdo = Database::connection();
$statement = $pdo->prepare(
    'INSERT INTO users (email, password_hash, role, status, approved_at)
     VALUES (:email, :password_hash, "admin", "approved", NOW())
     ON DUPLICATE KEY UPDATE
        password_hash = VALUES(password_hash),
        role = "admin",
        status = "approved",
        approved_at = COALESCE(approved_at, NOW())'
);
$statement->execute([
    'email' => strtolower(trim($email)),
    'password_hash' => password_hash($password, PASSWORD_DEFAULT),
]);

fwrite(STDOUT, "Admin-User wurde angelegt oder aktualisiert: {$email}\n");
