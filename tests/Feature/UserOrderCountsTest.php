<?php

namespace Tests\Feature;

use App\Models\City;
use App\Models\Executor;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * count_orders значит разное для двух ролей: у user — сколько он выставил
 * заказов как заказчик, у executor — сколько выполнил. Раньше оба отдавали
 * «выполнено как исполнитель», и у заказчика всегда стоял 0.
 */
class UserOrderCountsTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $phone, City $city): User
    {
        return User::create([
            'name' => 'User ' . $phone,
            'phone' => $phone,
            'password' => Hash::make('secret123'),
            'is_phone_confirmed' => true,
            'city_id' => $city->id,
        ]);
    }

    private function makeOrder(User $customer, int $status, int $executorId = 0): Order
    {
        return Order::create([
            'user_id' => $customer->id,
            'title' => 'Заказ',
            'category_id' => 1,
            'city_id' => $customer->city_id,
            'executor_id' => $executorId,
            'status' => $status,
        ]);
    }

    public function test_customer_count_is_placed_orders_and_executor_count_is_completed(): void
    {
        $city = City::create(['name' => 'Алматы']);
        $customer = $this->makeUser('+77010000001', $city);
        $executorUser = $this->makeUser('+77020000001', $city);
        $executor = Executor::create([
            'user_id' => $executorUser->id,
            'name' => 'Цех',
            'full_address' => 'Алматы, ул. Промышленная, 1',
        ]);

        // Заказчик: два видимых заказа и один на модерации (не считается).
        $this->makeOrder($customer, Order::STATUS_ACTIVE);
        $this->makeOrder($customer, Order::STATUS_MODERATE);
        $completed = $this->makeOrder($customer, Order::STATUS_COMPLETED, $executor->id);
        // Исполнитель: один завершённый, один в работе (не считается).
        $this->makeOrder($customer, Order::STATUS_HAS_EXECUTOR, $executor->id);

        $this->getJson('/api/order/' . $completed->id)
            ->assertStatus(200)
            ->assertJsonPath('order.user.count_orders', 3)
            ->assertJsonPath('order.executor.count_orders', 1);

        $this->getJson('/api/user/' . $customer->id . '/public')
            ->assertStatus(200)
            ->assertJsonPath('user.count_orders', 3);
    }
}
