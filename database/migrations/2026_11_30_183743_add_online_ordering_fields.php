<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->boolean('is_online_orderable')->default(true)->after('is_available');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->string('source', 20)->default('pos')->after('type');
            $table->timestamp('estimated_ready_at')->nullable()->after('confirmed_at');
            $table->unsignedSmallInteger('estimated_prep_minutes')->nullable()->after('estimated_ready_at');
            $table->string('idempotency_key', 64)->nullable()->after('cancelled_at');
            $table->string('customer_access_token', 64)->nullable()->after('idempotency_key');

            $table->unique(['restaurant_id', 'idempotency_key']);
            $table->index(['restaurant_id', 'source', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropUnique(['restaurant_id', 'idempotency_key']);
            $table->dropIndex(['restaurant_id', 'source', 'created_at']);
            $table->dropColumn([
                'source',
                'estimated_ready_at',
                'estimated_prep_minutes',
                'idempotency_key',
                'customer_access_token',
            ]);
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('is_online_orderable');
        });
    }
};
