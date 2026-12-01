<?php

namespace Tests\Feature;

use App\Admin\AdminError;
use App\Admin\Engine;
use App\Models\City;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Удаление пользователя из админки: soft delete, токены отозваны, админов не трогаем. */
class AdminUserDeleteTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role = 'user'): User
    {
        return User::create(['name' => 'U', 'phone' => '+77001234567', 'password' => 'secret123', 'role' => $role,
            'is_phone_confirmed' => true, 'city_id' => City::firstOrCreate(['name' => 'Алматы'])->id]);
    }

    public function test_user_is_soft_deleted_and_tokens_revoked(): void
    {
        $u = $this->user();
        $u->createToken('api');

        Engine::for('user')->remove($u->id);

        $this->assertSoftDeleted('users', ['id' => $u->id]);
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_admin_cannot_be_deleted(): void
    {
        $u = $this->user('admin');

        $this->expectException(AdminError::class);
        Engine::for('user')->remove($u->id);
    }
}
