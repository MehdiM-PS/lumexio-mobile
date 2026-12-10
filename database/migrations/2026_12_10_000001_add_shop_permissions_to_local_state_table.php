<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('local_state', function (Blueprint $table) {
            $table->text('shop_permissions')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('local_state', function (Blueprint $table) {
            $table->dropColumn('shop_permissions');
        });
    }
};
