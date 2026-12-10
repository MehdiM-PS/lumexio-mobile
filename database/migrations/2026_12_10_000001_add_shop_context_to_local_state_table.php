<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('local_state', function (Blueprint $table) {
            $table->string('shop_currency', 3)->nullable()->after('shop_id');
            $table->text('shop_permissions')->nullable()->after('shop_currency');
            $table->unsignedTinyInteger('dashboard_day_scope')->nullable()->after('shop_permissions');
            $table->date('dashboard_day_scope_on')->nullable()->after('dashboard_day_scope');
        });
    }

    public function down(): void
    {
        Schema::table('local_state', function (Blueprint $table) {
            $table->dropColumn(['shop_currency', 'shop_permissions', 'dashboard_day_scope', 'dashboard_day_scope_on']);
        });
    }
};
