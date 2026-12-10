<?php

namespace App\Models;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class LocalState extends Model
{
    protected $table = 'local_state';

    protected $fillable = ['token', 'shop_id', 'active_shop_name', 'active_shop_currency', 'unread_alert_count', 'open_recommendation_count', 'push_token', 'shop_permissions'];

    protected function casts(): array
    {
        return [
            'token' => 'encrypted',
            'shop_permissions' => 'array',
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
            'shop_permissions' => null,
        ]);
    }

    /**
     * Makes $shop (a ShopResource) the active shop, keeping its name, currency and the
     * member's page permissions for the screens to read offline.
     *
     * @param  array<string, mixed>  $shop
     */
    public function rememberShop(array $shop): void
    {
        $this->update([
            'shop_id' => $shop['id'],
            'active_shop_name' => $shop['name'] ?? $this->active_shop_name,
            'active_shop_currency' => $shop['currency'] ?? $this->active_shop_currency,
            'shop_permissions' => is_array($shop['permissions'] ?? null) ? $shop['permissions'] : null,
        ]);
    }

    /**
     * Whether the member's shop role can open $page (a web ShopPage value). Unknown
     * permissions (older API, no shop yet) never hide anything: the API still answers 403.
     */
    public function canRead(string $page): bool
    {
        return ($this->shop_permissions[$page] ?? null) !== 'none';
    }

    /** Whether the member's shop role can change data on $page. */
    public function canEdit(string $page): bool
    {
        $level = $this->shop_permissions[$page] ?? null;

        return $level === null || $level === 'edit';
    }

    /** @param  list<string>  $pages */
    public function canReadAny(array $pages): bool
    {
        return collect($pages)->contains(fn (string $page): bool => $this->canRead($page));
    }
}
