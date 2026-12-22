<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('go_expense_members', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('go_shared_expenses', function (Blueprint $table) {
            $table->id();
            $table->string('description');
            $table->decimal('amount', 12, 2);
            $table->foreignId('paid_by_member_id')->constrained('go_expense_members')->cascadeOnDelete();
            $table->timestamps();
        });

        Schema::create('go_shared_expense_member', function (Blueprint $table) {
            $table->id();
            $table->foreignId('go_shared_expense_id')->constrained()->cascadeOnDelete();
            $table->foreignId('go_expense_member_id')->constrained()->cascadeOnDelete();
            $table->unique(['go_shared_expense_id', 'go_expense_member_id'], 'go_shared_expense_member_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('go_shared_expense_member');
        Schema::dropIfExists('go_shared_expenses');
        Schema::dropIfExists('go_expense_members');
    }
};
