<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('go_expense_members', function (Blueprint $table) {
            $table->foreignId('go_trip_id')->nullable()->after('id')->constrained('go_trips')->cascadeOnDelete();
        });

        Schema::table('go_shared_expenses', function (Blueprint $table) {
            $table->foreignId('go_trip_id')->nullable()->after('id')->constrained('go_trips')->cascadeOnDelete();
        });

        $hasExistingRows = DB::table('go_expense_members')->exists()
            || DB::table('go_shared_expenses')->exists();

        if (! $hasExistingRows) {
            return;
        }

        $tripId = DB::table('go_trips')->insertGetId([
            'name' => 'Current trip',
            'share_token' => Str::lower(Str::random(12)),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('go_expense_members')->whereNull('go_trip_id')->update(['go_trip_id' => $tripId]);
        DB::table('go_shared_expenses')->whereNull('go_trip_id')->update(['go_trip_id' => $tripId]);
    }

    public function down(): void
    {
        Schema::table('go_shared_expenses', function (Blueprint $table) {
            $table->dropConstrainedForeignId('go_trip_id');
        });

        Schema::table('go_expense_members', function (Blueprint $table) {
            $table->dropConstrainedForeignId('go_trip_id');
        });
    }
};
