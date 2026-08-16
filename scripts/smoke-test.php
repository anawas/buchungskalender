<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';

$checks = [];

function assert_true(bool $condition, string $message): void
{
    global $checks;

    if (!$condition) {
        fwrite(STDERR, "FAIL: {$message}\n");
        exit(1);
    }

    $checks[] = $message;
}

$pdo = Database::connection();
$suffix = bin2hex(random_bytes(4));
$email = "smoke-{$suffix}@example.com";
$password = bin2hex(random_bytes(12));
$offset = hexdec(substr($suffix, 0, 4)) % 20000;
$baseDate = (new DateTimeImmutable('2030-01-01'))->modify("+{$offset} days");

Auth::register($email, $password);
$pendingUser = Auth::findByEmail($email);
assert_true($pendingUser !== null && $pendingUser['status'] === 'pending', 'Registrierung erzeugt pending User');

Auth::setApprovalStatus((int) $pendingUser['id'], 'approved');
$approvedUser = Auth::login($email, $password);
assert_true((int) $approvedUser['id'] === (int) $pendingUser['id'], 'Freigegebener User kann sich anmelden');

$startDate = $baseDate->format('Y-m-d');
$endDate = $baseDate->modify('+2 days')->format('Y-m-d');
$bookingId = Booking::create((int) $approvedUser['id'], $startDate, $endDate);
$booking = Booking::findForUser($bookingId, (int) $approvedUser['id']);
assert_true($booking !== null && $booking['start_date'] === $startDate, 'Buchung kann angelegt werden');

try {
    Booking::create(
        (int) $approvedUser['id'],
        $baseDate->modify('+1 day')->format('Y-m-d'),
        $baseDate->modify('+3 days')->format('Y-m-d')
    );
    assert_true(false, 'Ueberschneidung wird verhindert');
} catch (InvalidArgumentException) {
    assert_true(true, 'Ueberschneidung wird verhindert');
}

$updatedStart = $baseDate->modify('+3 days')->format('Y-m-d');
$updatedEnd = $baseDate->modify('+5 days')->format('Y-m-d');
Booking::update($bookingId, (int) $approvedUser['id'], $updatedStart, $updatedEnd);
$updatedBooking = Booking::findForUser($bookingId, (int) $approvedUser['id']);
assert_true($updatedBooking !== null && $updatedBooking['end_date'] === $updatedEnd, 'Buchung kann geaendert werden');

Booking::delete($bookingId, (int) $approvedUser['id']);
assert_true(Booking::findForUser($bookingId, (int) $approvedUser['id']) === null, 'Buchung kann geloescht werden');

$pdo->prepare('DELETE FROM users WHERE id = :id')->execute(['id' => $approvedUser['id']]);

foreach ($checks as $check) {
    echo "OK: {$check}\n";
}
echo "Smoke-Test erfolgreich.\n";
