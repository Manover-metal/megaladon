<?php

namespace Tests\Feature;

use App\Http\Middleware\NormalizePhones;
use App\Models\City;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

/** Клиент шлёт номер с маской — на вход сервиса он приходит нормализованным. */
class NormalizePhonesMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_with_formatted_phone_finds_user_stored_normalized(): void
    {
        $city = City::create(['name' => 'Алматы']);
        User::create(['name' => 'U', 'phone' => '+77074054407', 'password' => 'secret123',
            'is_phone_confirmed' => true, 'city_id' => $city->id]);

        $this->postJson('/api/auth/login', ['phone' => '+7 (707) 405-44-07', 'password' => 'secret123'])
            ->assertStatus(200);
    }

    public function test_register_stores_normalized_phone(): void
    {
        $city = City::create(['name' => 'Алматы']);

        $this->postJson('/api/auth/register', ['name' => 'Новый', 'phone' => '8 (707) 405-44-08',
            'password' => 'secret123', 'password_confirmation' => 'secret123', 'city_id' => $city->id]);

        $this->assertDatabaseHas('users', ['phone' => '+77074054408']);
    }

    /** Напрямую: email в поле phone не трогаем, контакты магазина типа phone приводим, остальные нет. */
    public function test_middleware_patches_only_phone_like_values(): void
    {
        $request = Request::create('/api/x', 'POST', [
            'phone' => 'admin@manovermetal.kz',
            'additional_phone' => '+7',
            'contacts' => [
                ['type' => 'phone', 'value' => '8 (707) 405-44-07'],
                ['type' => 'site', 'value' => 'https://manovermetal.kz'],
            ],
        ]);

        (new NormalizePhones())->handle($request, fn () => null);

        $this->assertSame('admin@manovermetal.kz', $request->input('phone'));
        $this->assertNull($request->input('additional_phone'));
        $this->assertSame('+77074054407', $request->input('contacts.0.value'));
        $this->assertSame('https://manovermetal.kz', $request->input('contacts.1.value'));
    }
}
