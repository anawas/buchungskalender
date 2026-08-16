<?php

declare(strict_types=1);

final class Mailer
{
    public static function bookingConfirmation(array $user, array $booking, string $action): void
    {
        $subject = 'Buchung ' . $action;
        $body = sprintf(
            "Guten Tag\n\nIhre Buchung wurde %s.\n\nZeitraum: %s bis %s\n\nFreundliche Grüsse\n%s\n",
            $action,
            format_date_de($booking['start_date']),
            format_date_de($booking['end_date']),
            config_value('app', 'name')
        );

        self::send($user['email'], $subject, $body);
    }

    public static function send(string $to, string $subject, string $body): void
    {
        $from = config_value('app', 'mail_from');
        $headers = [
            'From: ' . $from,
            'Reply-To: ' . $from,
            'Content-Type: text/plain; charset=UTF-8',
        ];

        if (config_value('app', 'mail_enabled')) {
            mail($to, $subject, $body, implode("\r\n", $headers));
            return;
        }

        $logFile = config_value('app', 'mail_log');
        $logDir = dirname($logFile);
        if (!is_dir($logDir)) {
            mkdir($logDir, 0775, true);
        }

        file_put_contents(
            $logFile,
            sprintf("[%s] To: %s\nSubject: %s\n%s\n\n", date('c'), $to, $subject, $body),
            FILE_APPEND
        );
    }
}
