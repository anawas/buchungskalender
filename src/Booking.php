<?php

declare(strict_types=1);

final class Booking
{
    public static function allOverlappingRange(string $from, string $to): array
    {
        $statement = Database::connection()->prepare(
            'SELECT id, start_date, end_date FROM bookings WHERE start_date <= :to AND end_date >= :from ORDER BY start_date ASC'
        );
        $statement->execute(['from' => $from, 'to' => $to]);

        return $statement->fetchAll();
    }

    public static function allPublic(): array
    {
        return Database::connection()
            ->query('SELECT id, start_date, end_date FROM bookings ORDER BY start_date ASC')
            ->fetchAll();
    }

    public static function forUser(int $userId): array
    {
        $statement = Database::connection()->prepare(
            'SELECT id, start_date, end_date, created_at, updated_at FROM bookings WHERE user_id = :user_id ORDER BY start_date ASC'
        );
        $statement->execute(['user_id' => $userId]);

        return $statement->fetchAll();
    }

    public static function findForUser(int $bookingId, int $userId): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT * FROM bookings WHERE id = :id AND user_id = :user_id LIMIT 1'
        );
        $statement->execute(['id' => $bookingId, 'user_id' => $userId]);
        $booking = $statement->fetch();

        return $booking ?: null;
    }

    public static function create(int $userId, string $startDate, string $endDate): int
    {
        self::validateRange($startDate, $endDate);
        self::ensureAvailable($startDate, $endDate);

        $statement = Database::connection()->prepare(
            'INSERT INTO bookings (user_id, start_date, end_date) VALUES (:user_id, :start_date, :end_date)'
        );
        $statement->execute([
            'user_id' => $userId,
            'start_date' => $startDate,
            'end_date' => $endDate,
        ]);

        return (int) Database::connection()->lastInsertId();
    }

    public static function update(int $bookingId, int $userId, string $startDate, string $endDate): void
    {
        self::validateRange($startDate, $endDate);

        if (self::findForUser($bookingId, $userId) === null) {
            throw new InvalidArgumentException('Diese Buchung wurde nicht gefunden.');
        }

        self::ensureAvailable($startDate, $endDate, $bookingId);

        $statement = Database::connection()->prepare(
            'UPDATE bookings SET start_date = :start_date, end_date = :end_date WHERE id = :id AND user_id = :user_id'
        );
        $statement->execute([
            'id' => $bookingId,
            'user_id' => $userId,
            'start_date' => $startDate,
            'end_date' => $endDate,
        ]);
    }

    public static function delete(int $bookingId, int $userId): void
    {
        $statement = Database::connection()->prepare('DELETE FROM bookings WHERE id = :id AND user_id = :user_id');
        $statement->execute(['id' => $bookingId, 'user_id' => $userId]);
    }

    public static function deleteMany(array $bookingIds, int $userId): int
    {
        $ids = array_values(array_filter(array_map('intval', $bookingIds), static fn (int $id): bool => $id > 0));
        if ($ids === []) {
            return 0;
        }

        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $statement = Database::connection()->prepare(
            'DELETE FROM bookings WHERE user_id = ? AND id IN (' . $placeholders . ')'
        );
        $statement->execute(array_merge([$userId], $ids));

        return $statement->rowCount();
    }

    private static function validateRange(string $startDate, string $endDate): void
    {
        $start = parse_booking_date($startDate, 'Startdatum');
        $end = parse_booking_date($endDate, 'Enddatum');

        if ($end < $start) {
            throw new InvalidArgumentException('Das Enddatum darf nicht vor dem Startdatum liegen.');
        }
    }

    private static function ensureAvailable(string $startDate, string $endDate, ?int $exceptBookingId = null): void
    {
        $sql = 'SELECT COUNT(*) FROM bookings WHERE start_date <= :end_date AND end_date >= :start_date';
        $params = [
            'start_date' => $startDate,
            'end_date' => $endDate,
        ];

        if ($exceptBookingId !== null) {
            $sql .= ' AND id <> :except_id';
            $params['except_id'] = $exceptBookingId;
        }

        $statement = Database::connection()->prepare($sql);
        $statement->execute($params);

        if ((int) $statement->fetchColumn() > 0) {
            throw new InvalidArgumentException('Der gewählte Zeitraum überschneidet sich mit einer bestehenden Buchung.');
        }
    }
}
