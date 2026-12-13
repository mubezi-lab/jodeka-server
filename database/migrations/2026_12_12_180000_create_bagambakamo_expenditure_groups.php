<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bagambakamo_expenditure_groups', function (Blueprint $table) {
            $table->id();
            $table->date('expense_date');
            $table->string('category');
            $table->string('category_key', 160);
            $table->decimal('expected_amount', 15, 2);
            $table->decimal('contribution_per_member', 15, 2)->default(0);
            $table->foreignId('contribution_type_id')->nullable();
            $table->timestamps();

            $table->unique(['expense_date', 'category_key'], 'bbk_exp_group_date_category_unique');
            $table->foreign('contribution_type_id', 'bbk_exp_grp_ctype_fk')
                ->references('id')->on('bagambakamo_contribution_types')
                ->nullOnDelete();
        });

        Schema::create('bagambakamo_expenditure_group_expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('expenditure_group_id');
            $table->foreignId('expense_id')->unique('bbk_exp_grp_exp_unique');
            $table->timestamps();

            $table->foreign('expenditure_group_id', 'bbk_exp_grp_exp_group_fk')
                ->references('id')->on('bagambakamo_expenditure_groups')
                ->cascadeOnDelete();
            $table->foreign('expense_id', 'bbk_exp_grp_exp_expense_fk')
                ->references('id')->on('bagambakamo_expenses')
                ->restrictOnDelete();
        });

        Schema::create('bagambakamo_expenditure_group_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('expenditure_group_id');
            $table->foreignId('member_id');
            $table->string('membership_type', 20);
            $table->decimal('amount_due', 15, 2)->default(0);
            $table->timestamps();

            $table->unique(['expenditure_group_id', 'member_id'], 'bbk_exp_group_member_unique');
            $table->foreign('expenditure_group_id', 'bbk_exp_grp_mem_group_fk')
                ->references('id')->on('bagambakamo_expenditure_groups')
                ->cascadeOnDelete();
            $table->foreign('member_id', 'bbk_exp_grp_mem_member_fk')
                ->references('id')->on('bagambakamo_members')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bagambakamo_expenditure_group_members');
        Schema::dropIfExists('bagambakamo_expenditure_group_expenses');
        Schema::dropIfExists('bagambakamo_expenditure_groups');
    }
};
