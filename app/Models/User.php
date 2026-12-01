<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var string[]
     */
    protected $fillable = [
        'name',
        'phone',
        'photo_url',
        'password',
        'is_phone_confirmed',
        'city_id',
        'email',
        'role',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array
     */
    protected $hidden = [
        'password',
    ];

    protected $casts = [
        'banned_at' => 'datetime',
    ];

    public function isBanned(): bool
    {
        return !is_null($this->banned_at);
    }

    // Бан выкидывает из приложения сразу: токены удаляются, следующий запрос
    // получает 401, вход по паролю отказывает в AuthService::login.
    public function ban(?string $reason): void
    {
        $this->forceFill(['banned_at' => now(), 'ban_reason' => $reason])->save();
        (new \App\Services\v1\TokenService())->revokeAll($this);
    }

    public function unban(): void
    {
        $this->forceFill(['banned_at' => null, 'ban_reason' => null])->save();
    }

    public function blocks()
    {
        return $this->hasMany(UserBlock::class);
    }

    /**
     * Куда канал FCM отправляет пуш для этого пользователя.
     */
    public function routeNotificationForFcm()
    {
        return $this->device_token;
    }

    public function city()
    {
        return $this->belongsTo(City::class);
    }

    public function executor()
    {
        return $this->hasOne(Executor::class, 'user_id', 'id');
    }

    public function store()
    {
        return $this->hasOne(Store::class, 'user_id', 'id');
    }

    /**
     * Сколько заказов пользователь выставил как заказчик: без модерации и
     * архива, как в его списке «мои заказы». Это число идёт в UserPresenter;
     * countCompletedOrders() — про роль исполнителя и идёт в ExecutorPresenter.
     */
    public function countPlacedOrders()
    {
        return Order::where('user_id', $this->id)
            ->whereIn('status', Order::LISTED_STATUSES)
            ->count();
    }

    public function countCompletedOrders()
    {
        // orders.executor_id хранит id исполнителя, а не пользователя.
        if (is_null($this->executor)) {
            return 0;
        }

        return Order::where('executor_id', $this->executor->id)
            ->where('status', Order::STATUS_COMPLETED)
            ->count();
    }

    public function setPasswordAttribute($value) {
        $this->attributes['password'] = Hash::make($value);
    }

    public function setPhotoUrlAttribute($value) {
        $path = $value->store('public/users');
        $this->attributes['photo_url'] = Storage::url($path);
    }
}
