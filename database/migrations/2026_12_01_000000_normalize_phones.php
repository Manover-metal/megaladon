<?php

use App\Support\Phone;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Приложение слало номера с маской («+7 (707) 405-44-07»), и так они легли в
 * базу. Приводим к «+7XXXXXXXXXX»; дальше это делает NormalizePhones.
 */
return new class extends Migration
{
    public function up()
    {
        // Таблица, колонка, можно ли обнулить мусор вроде «+7».
        $targets = [
            ['users', 'phone', false],
            ['phone_confirmations', 'phone', false],
            ['adverts', 'additional_phone', true],
            ['services', 'additional_phone', true],
            ['store_contacts', 'value', false],
        ];
        foreach ($targets as [$table, $col, $nullable]) {
            $q = DB::table($table)->select('id', $col);
            if ($table === 'store_contacts') {
                $q->whereIn('type', ['phone', 'home_phone']);
            }
            foreach ($q->whereNotNull($col)->get() as $row) {
                $new = Phone::normalize($row->$col) ?? ($nullable ? null : $row->$col);
                if ($new !== $row->$col) {
                    DB::table($table)->where('id', $row->id)->update([$col => $new]);
                }
            }
        }
    }

    public function down()
    {
        // Исходное форматирование не восстановить, да и незачем.
    }
};
