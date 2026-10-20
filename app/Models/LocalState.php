<?php

namespace App\Models;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class LocalState extends Model
{
    protected $table = 'local_state';

    protected $fillable = ['token', 'shop_id', 'active_shop_name', 'active_shop_currency', 'unread_alert_count', 'open_recommendation_count', 'push_token'];

    protected function casts(): array
    {
        return [
            'token' => 'encrypted',
        ];
    }

    protected function unreadAlertCount(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $value ?? 0,
        );
    }

    /**
     * A token encrypted under another APP_KEY (e.g. a rebuild with a new
     * key) can never be read again, so it is treated as a logout instead
     * of crashing every screen that touches the state.
     */
    public static function current(): self
    {
        $state = static::firstOrCreate(['id' => 1]);

        try {
            $state->token;
        } catch (DecryptException) {
            $state->clearToken();
        }

        return $state;
    }

    public function clearToken(): void
    {
        $this->update([
            'token' => null,
            'shop_id' => null,
            'active_shop_name' => null,
            'active_shop_currency' => 'EUR',
            'unread_alert_count' => 0,
            'open_recommendation_count' => 0,
            'push_token' => null,
        ]);
    }
}
