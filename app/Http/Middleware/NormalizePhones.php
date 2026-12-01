<?php

namespace App\Http\Middleware;

use App\Support\Phone;
use Closure;
use Illuminate\Http\Request;

/**
 * Приводит телефоны во входящих запросах к виду «+7XXXXXXXXXX» до валидации
 * и сохранения: phone, additional_phone и контакты магазина типа phone.
 * Одно место вместо правок в каждом FormRequest, сервисе и админке.
 */
class NormalizePhones
{
    public function handle(Request $request, Closure $next)
    {
        $patch = [];
        foreach (['phone', 'additional_phone'] as $key) {
            $v = $request->input($key);
            // Админка в поле phone принимает и email — буквы оставляем как есть.
            if (is_string($v) && !preg_match('/[a-zA-Z@]/', $v)) {
                $patch[$key] = Phone::normalize($v);
            }
        }

        $contacts = $request->input('contacts');
        if (is_array($contacts)) {
            $changed = false;
            foreach ($contacts as $i => $c) {
                if (is_array($c) && in_array($c['type'] ?? '', ['phone', 'home_phone'], true) && is_string($c['value'] ?? null)) {
                    // Контакт без номера — не контакт; колонка value NOT NULL.
                    $contacts[$i]['value'] = Phone::normalize($c['value']) ?? '';
                    $changed = true;
                }
            }
            if ($changed) {
                $patch['contacts'] = $contacts;
            }
        }

        if ($patch) {
            $request->merge($patch);
        }

        return $next($request);
    }
}
