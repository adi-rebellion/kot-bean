<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('go_shared_expenses', function (Blueprint $table) {
            $table->index(['go_trip_id', 'created_at'], 'go_shared_expenses_trip_created_index');
        });

        Schema::table('go_expense_members', function (Blueprint $table) {
            $table->index(['go_trip_id', 'name'], 'go_expense_members_trip_name_index');
        });
    }

    public function down(): void
    {
        Schema::table('go_shared_expenses', function (Blueprint $table) {
            $table->dropIndex('go_shared_expenses_trip_created_index');
        });

        Schema::table('go_expense_members', function (Blueprint $table) {
            $table->dropIndex('go_expense_members_trip_name_index');
        });
    }
};
