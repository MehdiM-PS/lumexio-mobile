<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LocalState extends Model
{
    protected $table = 'local_state';

    protected $fillable = ['token', 'shop_id', 'shop_currency', 'shop_permissions', 'dashboard_day_scope', 'dashboard_day_scope_on'];

    protected function casts(): array
    {
        return [
            'token' => 'encrypted',
            'shop_permissions' => 'array',
            'dashboard_day_scope' => 'integer',
            'dashboard_day_scope_on' => 'date',
        ];
    }

    public static function current(): self
    {
        return static::firstOrCreate(['id' => 1]);
    }

    public function clearToken(): void
    {
        $this->update([
            'token' => null,
            'shop_id' => null,
            'shop_currency' => null,
            'shop_permissions' => null,
            'dashboard_day_scope' => null,
            'dashboard_day_scope_on' => null,
        ]);
    }

    /**
     * Keeps the selected shop and what the API says about it: its currency and the member's
     * level on each page (`permissions`: page => none|read|edit).
     *
     * @param  array<string, mixed>  $shop  A ShopResource from /shops.
     */
    public function selectShop(array $shop): void
    {
        $this->update([
            'shop_id' => $shop['id'],
            'shop_currency' => $shop['currency'] ?? null,
            'shop_permissions' => is_array($shop['permissions'] ?? null) ? $shop['permissions'] : null,
        ]);
    }

    /**
     * Whether the member may open the page of the selected shop. Unknown permissions (no shop
     * loaded yet, or a page the API does not list) leave the page open: the API still answers
     * 403 when access is really missing.
     */
    public function canRead(string $page): bool
    {
        $level = $this->shop_permissions[$page] ?? null;

        return $level === null || $level !== 'none';
    }

    public function canEdit(string $page): bool
    {
        $level = $this->shop_permissions[$page] ?? null;

        return $level === null || $level === 'edit';
    }
}
