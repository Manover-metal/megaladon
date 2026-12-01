<?php

namespace Tests\Feature;

use App\Models\City;
use App\Models\OrderCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * POST /api/order/create: описание необязательно — как у услуг и объявлений.
 * Раньше правило было required, и заказ без описания не создавался.
 */
class OrderCreateWithoutDescriptionTest extends TestCase
{
    use RefreshDatabase;

    public function test_order_is_created_without_description(): void
    {
        $city = City::create(['name' => 'Алматы']);
        $category = OrderCategory::create(['title' => 'Лазерная резка', 'parent_id' => 0]);
        $user = User::create([
            'name' => 'Заказчик',
            'phone' => '+77010000001',
            'password' => Hash::make('secret123'),
            'is_phone_confirmed' => true,
            'city_id' => $city->id,
        ]);

        $response = $this->withToken($user->createToken('api')->plainTextToken)
            ->postJson('/api/order/create', [
                'title' => 'Раскрой листа 3 мм',
                'category_id' => $category->id,
                'execution_days' => 5,
                'city_id' => $city->id,
            ]);

        $response->assertStatus(200);
        $this->assertDatabaseHas('orders', ['title' => 'Раскрой листа 3 мм', 'description' => null]);
    }
}
