<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';

$action = $_GET['action'] ?? 'dashboard';

try {
    match ($action) {
        'login' => show_login(),
        'do_login' => do_login(),
        'register' => show_register(),
        'do_register' => do_register(),
        'logout' => do_logout(),
        'create_booking' => create_booking(),
        'edit_booking' => show_edit_booking(),
        'update_booking' => update_booking(),
        'delete_bookings' => delete_bookings(),
        'admin' => show_admin(),
        'approve_user' => approve_user(),
        'delete_user' => delete_user(),
        default => show_dashboard(),
    };
} catch (Throwable $exception) {
    set_flash('error', $exception->getMessage());
    $fallback = match ($action) {
        'do_login' => 'login',
        'do_register' => 'register',
        'approve_user', 'delete_user' => 'admin',
        default => 'dashboard',
    };
    redirect_to($fallback);
}

function render_header(string $title): void
{
    $user = current_user();
    ?>
    <!doctype html>
    <html lang="de">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title><?= e($title) ?> - <?= e(config_value('app', 'name')) ?></title>
        <link rel="stylesheet" href="css/styles.css">
    </head>
    <body>
    <header class="topbar">
        <a class="brand" href="<?= e(url('dashboard')) ?>"><?= e(config_value('app', 'name')) ?></a>
        <nav class="nav">
            <?php if ($user): ?>
                <?php if ($user['role'] === 'admin'): ?>
                    <a href="<?= e(url('admin')) ?>">Administration</a>
                <?php endif; ?>
                <span><?= e($user['email']) ?></span>
                <a href="<?= e(url('logout')) ?>">Abmelden</a>
            <?php else: ?>
                <a href="<?= e(url('login')) ?>">Anmelden</a>
                <a href="<?= e(url('register')) ?>">Konto beantragen</a>
            <?php endif; ?>
        </nav>
    </header>
    <main class="page">
        <?php foreach (flashes() as $flash): ?>
            <div class="flash flash-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
        <?php endforeach; ?>
    <?php
}

function render_footer(): void
{
    ?>
    </main>
    </body>
    </html>
    <?php
}

function show_login(): void
{
    render_header('Anmelden');
    ?>
    <section class="auth-panel">
        <h1>Anmelden</h1>
        <form method="post" action="<?= e(url('do_login')) ?>" class="form">
            <?= csrf_field() ?>
            <label>E-Mail-Adresse
                <input type="email" name="email" autocomplete="email" required>
            </label>
            <label>Passwort
                <input type="password" name="password" autocomplete="current-password" required>
            </label>
            <button type="submit">Anmelden</button>
        </form>
    </section>
    <?php
    render_footer();
}

function do_login(): void
{
    verify_csrf();
    Auth::login((string) ($_POST['email'] ?? ''), (string) ($_POST['password'] ?? ''));
    set_flash('success', 'Sie sind angemeldet.');
    redirect_to('dashboard');
}

function show_register(): void
{
    render_header('Konto beantragen');
    ?>
    <section class="auth-panel">
        <h1>Konto beantragen</h1>
        <form method="post" action="<?= e(url('do_register')) ?>" class="form">
            <?= csrf_field() ?>
            <label>E-Mail-Adresse
                <input type="email" name="email" autocomplete="email" required>
            </label>
            <label>Passwort
                <input type="password" name="password" autocomplete="new-password" minlength="8" required>
            </label>
            <button type="submit">Konto beantragen</button>
        </form>
    </section>
    <?php
    render_footer();
}

function do_register(): void
{
    verify_csrf();
    Auth::register((string) ($_POST['email'] ?? ''), (string) ($_POST['password'] ?? ''));
    set_flash('success', 'Ihr Kontoantrag wurde gespeichert. Ein Administrator muss ihn freigeben.');
    redirect_to('login');
}

function do_logout(): void
{
    Auth::logout();
    set_flash('success', 'Sie sind abgemeldet.');
    redirect_to('login');
}

function show_dashboard(): void
{
    $user = require_login();
    $month = month_parameter();
    $nextMonth = $month->modify('+1 month');
    $publicBookings = Booking::allPublic();
    $ownBookings = Booking::forUser((int) $user['id']);

    render_header('Kalender');
    ?>
    <section class="toolbar" id="kalender">
        <a class="button secondary" href="<?= e(url('dashboard', ['month' => $month->modify('-1 month')->format('Y-m')])) ?>">Vorheriger Monat</a>
        <h1><?= e(format_month_de($month)) ?> – <?= e(format_month_de($nextMonth)) ?></h1>
        <a class="button secondary" href="<?= e(url('dashboard', ['month' => $month->modify('+1 month')->format('Y-m')])) ?>">Nächster Monat</a>
    </section>

    <div class="calendar-months">
        <?= render_calendar_month($month, (int) $user['id']) ?>
        <?= render_calendar_month($nextMonth, (int) $user['id']) ?>
    </div>

    <section class="grid two-columns">
        <div class="panel">
            <h2>Neue Buchung</h2>
            <form method="post" action="<?= e(url('create_booking')) ?>" class="form">
                <?= csrf_field() ?>
                <label>Startdatum
                    <input type="date" name="start_date" required>
                </label>
                <label>Enddatum
                    <input type="date" name="end_date" required>
                </label>
                <button type="submit">Buchen</button>
            </form>
        </div>

        <div class="panel">
            <h2>Legende</h2>
            <div class="legend"><span class="legend-box booked"></span> Gebucht</div>
            <div class="legend"><span class="legend-box own"></span> Eigene Buchung</div>
        </div>
    </section>

    <section class="panel">
        <h2>Alle bestehenden Buchungen</h2>
        <?= render_bookings($publicBookings, array_column($ownBookings, 'id')) ?>
    </section>
    <?php
    render_footer();
}

function create_booking(): void
{
    $user = require_login();
    verify_csrf();

    $startDate = (string) ($_POST['start_date'] ?? '');
    $endDate = (string) ($_POST['end_date'] ?? '');
    $bookingId = Booking::create((int) $user['id'], $startDate, $endDate);

    $booking = Booking::findForUser($bookingId, (int) $user['id']);
    if ($booking) {
        Mailer::bookingConfirmation($user, $booking, 'angelegt');
    }

    set_flash('success', 'Die Buchung wurde angelegt und per E-Mail bestätigt.');
    redirect_to('dashboard');
}

function show_edit_booking(): void
{
    $user = require_login();
    $booking = Booking::findForUser((int) ($_GET['id'] ?? 0), (int) $user['id']);
    if ($booking === null) {
        throw new InvalidArgumentException('Diese Buchung wurde nicht gefunden.');
    }

    render_header('Buchung bearbeiten');
    ?>
    <section class="auth-panel">
        <h1>Buchung bearbeiten</h1>
        <form method="post" action="<?= e(url('update_booking')) ?>" class="form">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= e((string) $booking['id']) ?>">
            <label>Startdatum
                <input type="date" name="start_date" value="<?= e($booking['start_date']) ?>" required>
            </label>
            <label>Enddatum
                <input type="date" name="end_date" value="<?= e($booking['end_date']) ?>" required>
            </label>
            <button type="submit">Speichern</button>
            <a class="button secondary" href="<?= e(url('dashboard')) ?>">Abbrechen</a>
        </form>
    </section>
    <?php
    render_footer();
}

function update_booking(): void
{
    $user = require_login();
    verify_csrf();

    $bookingId = (int) ($_POST['id'] ?? 0);
    Booking::update(
        $bookingId,
        (int) $user['id'],
        (string) ($_POST['start_date'] ?? ''),
        (string) ($_POST['end_date'] ?? '')
    );

    $booking = Booking::findForUser($bookingId, (int) $user['id']);
    if ($booking) {
        Mailer::bookingConfirmation($user, $booking, 'geändert');
    }

    set_flash('success', 'Die Buchung wurde geändert und per E-Mail bestätigt.');
    redirect_to('dashboard');
}

function delete_bookings(): void
{
    $user = require_login();
    verify_csrf();

    if (isset($_POST['delete_single'])) {
        Booking::delete((int) $_POST['delete_single'], (int) $user['id']);
        set_flash('success', 'Die Buchung wurde gelöscht.');
        redirect_to('dashboard');
    }

    $bookingIds = $_POST['booking_ids'] ?? [];
    $count = Booking::deleteMany(is_array($bookingIds) ? $bookingIds : [], (int) $user['id']);
    set_flash('success', $count . ' Buchung(en) wurden gelöscht.');
    redirect_to('dashboard');
}

function show_admin(): void
{
    $admin = require_admin();
    $pendingUsers = Auth::pendingUsers();
    $allUsers = Auth::allUsers();

    render_header('Administration');
    ?>
    <section class="panel">
        <h1>Administration</h1>
        <h2>Offene Kontoanträge</h2>
        <?php if ($pendingUsers === []): ?>
            <p class="muted">Keine offenen Kontoanträge.</p>
        <?php else: ?>
            <table>
                <thead>
                <tr>
                    <th>E-Mail-Adresse</th>
                    <th>Beantragt am</th>
                    <th>Entscheidung</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($pendingUsers as $pendingUser): ?>
                    <tr>
                        <td><?= e($pendingUser['email']) ?></td>
                        <td><?= e(format_date_de(substr($pendingUser['created_at'], 0, 10))) ?></td>
                        <td>
                            <div class="actions">
                                <form method="post" action="<?= e(url('approve_user')) ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= e((string) $pendingUser['id']) ?>">
                                    <button type="submit" name="status" value="approved">Freigeben</button>
                                </form>
                                <form method="post" action="<?= e(url('approve_user')) ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= e((string) $pendingUser['id']) ?>">
                                    <button type="submit" name="status" value="rejected" class="danger">Ablehnen</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>

    <section class="panel">
        <h2>Alle Benutzer</h2>
        <table>
            <thead>
            <tr>
                <th>E-Mail-Adresse</th>
                <th>Rolle</th>
                <th>Status</th>
                <th>Buchungen</th>
                <th>Aktionen</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($allUsers as $listedUser): ?>
                <?php $isSelf = (int) $listedUser['id'] === (int) $admin['id']; ?>
                <tr>
                    <td><?= e($listedUser['email']) ?></td>
                    <td><?= e(role_label_de($listedUser['role'])) ?></td>
                    <td><?= e(status_label_de($listedUser['status'])) ?></td>
                    <td><?= e((string) $listedUser['booking_count']) ?></td>
                    <td>
                        <?php if ($isSelf): ?>
                            <span class="muted">Eigenes Konto</span>
                        <?php else: ?>
                            <?php
                            $confirmMessage = sprintf(
                                'Benutzer %s und %d Buchung(en) endgültig löschen?',
                                $listedUser['email'],
                                (int) $listedUser['booking_count']
                            );
                            ?>
                            <form method="post" action="<?= e(url('delete_user')) ?>"
                                  onsubmit="return confirm(<?= e((string) json_encode($confirmMessage, JSON_UNESCAPED_UNICODE)) ?>);">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= e((string) $listedUser['id']) ?>">
                                <button type="submit" class="danger small">Löschen</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </section>
    <?php
    render_footer();
}

function delete_user(): void
{
    $admin = require_admin();
    verify_csrf();

    $result = Auth::deleteUser((int) ($_POST['id'] ?? 0), (int) $admin['id']);
    set_flash('success', sprintf(
        'Der Benutzer %s und %d Buchung(en) wurden gelöscht.',
        $result['email'],
        $result['bookings']
    ));
    redirect_to('admin');
}

function approve_user(): void
{
    require_admin();
    verify_csrf();
    Auth::setApprovalStatus((int) ($_POST['id'] ?? 0), (string) ($_POST['status'] ?? ''));
    set_flash('success', 'Der Kontoantrag wurde aktualisiert.');
    redirect_to('admin');
}

function render_calendar_month(DateTimeImmutable $month, int $userId): string
{
    $calendar = build_calendar($month, $userId);

    ob_start();
    ?>
    <div class="calendar-month">
        <h2><?= e(format_month_de($month)) ?></h2>
        <section class="calendar" aria-label="Buchungskalender <?= e(format_month_de($month)) ?>">
            <?php foreach (['Mo', 'Di', 'Mi', 'Do', 'Fr', 'Sa', 'So'] as $weekday): ?>
                <div class="calendar-weekday"><?= e($weekday) ?></div>
            <?php endforeach; ?>
            <?php foreach ($calendar as $day): ?>
                <div class="<?= e($day['class']) ?>">
                    <span class="day-number"><?= e($day['label']) ?></span>
                </div>
            <?php endforeach; ?>
        </section>
    </div>
    <?php
    return (string) ob_get_clean();
}

function build_calendar(DateTimeImmutable $month, int $userId): array
{
    $firstDay = $month->modify('first day of this month');
    $lastDay = $month->modify('last day of this month');
    $gridStart = $firstDay->modify('-' . ((int) $firstDay->format('N') - 1) . ' days');
    $gridEnd = $lastDay->modify('+' . (7 - (int) $lastDay->format('N')) . ' days');

    $bookings = Booking::allOverlappingRange($gridStart->format('Y-m-d'), $gridEnd->format('Y-m-d'));
    $ownBookings = Booking::forUser($userId);
    $bookedDays = expand_booking_days($bookings);
    $ownDays = expand_booking_days($ownBookings);

    $days = [];
    for ($day = $gridStart; $day <= $gridEnd; $day = $day->modify('+1 day')) {
        $date = $day->format('Y-m-d');
        $classes = ['calendar-day'];
        if ($day->format('m') !== $month->format('m')) {
            $classes[] = 'outside-month';
        }
        if (isset($bookedDays[$date])) {
            $classes[] = 'is-booked';
        }
        if (isset($ownDays[$date])) {
            $classes[] = 'is-own';
        }

        $days[] = [
            'label' => $day->format('j'),
            'class' => implode(' ', $classes),
        ];
    }

    return $days;
}

function expand_booking_days(array $bookings): array
{
    $days = [];
    foreach ($bookings as $booking) {
        $start = new DateTimeImmutable($booking['start_date']);
        $end = new DateTimeImmutable($booking['end_date']);

        for ($day = $start; $day <= $end; $day = $day->modify('+1 day')) {
            $days[$day->format('Y-m-d')] = true;
        }
    }

    return $days;
}

function render_bookings(array $bookings, array $ownBookingIds = []): string
{
    if ($bookings === []) {
        return '<p class="muted">Noch keine Buchungen vorhanden.</p>';
    }

    $ownBookingIds = array_map('intval', $ownBookingIds);

    ob_start();
    ?>
    <form method="post" action="<?= e(url('delete_bookings')) ?>">
        <?= csrf_field() ?>
        <table>
            <thead>
            <tr>
                <th>Auswahl</th>
                <th>Start</th>
                <th>Ende</th>
                <th>Aktionen</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($bookings as $booking): ?>
                <?php $isOwn = in_array((int) $booking['id'], $ownBookingIds, true); ?>
                <tr<?= $isOwn ? ' class="own-booking"' : '' ?>>
                    <td>
                        <?php if ($isOwn): ?>
                            <input type="checkbox" name="booking_ids[]" value="<?= e((string) $booking['id']) ?>" aria-label="Buchung auswählen">
                        <?php endif; ?>
                    </td>
                    <td><?= calendar_date_link($booking['start_date']) ?></td>
                    <td>
                        <?= calendar_date_link($booking['end_date']) ?>
                        <?php if ($isOwn): ?>
                            <span class="badge">Meine Buchung</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($isOwn): ?>
                            <div class="actions">
                                <a class="button secondary small" href="<?= e(url('edit_booking', ['id' => $booking['id']])) ?>">Bearbeiten</a>
                                <button type="submit" name="delete_single" value="<?= e((string) $booking['id']) ?>" class="danger small">Löschen</button>
                            </div>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php if ($ownBookingIds !== []): ?>
            <button type="submit" class="danger">Ausgewählte löschen</button>
        <?php endif; ?>
    </form>
    <?php
    return (string) ob_get_clean();
}
