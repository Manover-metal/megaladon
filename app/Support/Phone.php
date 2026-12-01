<?php

namespace App\Support;

/**
 * Телефоны в базе лежат одним видом: «+77074054407». Форматирование — дело
 * клиентов (приложение, админка), сюда приходит что угодно: «+7 (707) 405-44-07»,
 * «8 707 405 44 07», «7074054407».
 */
class Phone
{
    /** null — номера нет: пустая строка или огрызок вроде «+7» из незаполненного поля. */
    public static function normalize(?string $raw): ?string
    {
        $d = preg_replace('/\D+/', '', (string) $raw) ?? '';
        if (strlen($d) < 10) {
            return null;
        }
        if (strlen($d) === 10) {
            $d = '7' . $d;
        }
        if (strlen($d) === 11 && $d[0] === '8') {
            $d[0] = '7';
        }

        return '+' . $d;
    }
}
