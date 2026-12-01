<?php

namespace Tests\Feature;

use App\Models\City;
use App\Models\Executor;
use App\Models\Order;
use App\Models\User;
use App\Notifications\FcmPushNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * Заказ прошёл модерацию (MODERATE -> ACTIVE): пуш заказчику — как и раньше,
 * плюс всем исполнителям, что заказ можно взять. Обычным пользователям и
 * автору заказа, даже если он сам исполнитель, — нет.
 */
class OrderActivatedPushTest extends TestCase
{
    use RefreshDatabase;

    private City $city;

    private function makeUser(string $phone, bool $executor = false): User
    {
        $this->city ??= City::create(['name' => 'Алматы']);
        $user = User::create(['name' => 'User ' . $phone, 'phone' => $phone, 'password' => 'secret123',
            'is_phone_confirmed' => true, 'city_id' => $this->city->id]);
        $user->forceFill(['push_notifications' => true, 'device_token' => 'device-' . $phone])->save();
        if ($executor) {
            Executor::create(['user_id' => $user->id, 'name' => 'Цех ' . $phone, 'full_address' => 'Алматы']);
        }

        return $user->refresh();
    }

    public function test_executors_get_a_push_when_order_becomes_active(): void
    {
        Notification::fake();
        $customer = $this->makeUser('+77010000001', executor: true);
        $executorA = $this->makeUser('+77020000001', executor: true);
        $executorB = $this->makeUser('+77020000002', executor: true);
        $plain = $this->makeUser('+77030000001');

        $order = Order::create(['user_id' => $customer->id, 'title' => 'Раскрой листа', 'category_id' => 1,
            'city_id' => $this->city->id, 'executor_id' => 0, 'status' => Order::STATUS_MODERATE]);
        $order->update(['status' => Order::STATUS_ACTIVE]);

        Notification::assertSentTo([$executorA, $executorB], FcmPushNotification::class,
            fn (FcmPushNotification $n) => $n->data()['type'] === 'new_order' && $n->data()['order_id'] === $order->id);
        Notification::assertNotSentTo($plain, FcmPushNotification::class);
        // Автору — только «прошёл модерацию», без «новый заказ» на свой же заказ.
        Notification::assertSentTo($customer, FcmPushNotification::class,
            fn (FcmPushNotification $n) => $n->data()['type'] === 'order_activated');
        Notification::assertNotSentTo($customer, FcmPushNotification::class,
            fn (FcmPushNotification $n) => $n->data()['type'] === 'new_order');
    }
}
