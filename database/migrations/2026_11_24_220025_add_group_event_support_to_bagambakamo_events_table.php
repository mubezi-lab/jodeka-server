
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        /*
        |--------------------------------------------------------------------------
        | SUPPORT INDIVIDUAL AND GROUP EVENTS
        |--------------------------------------------------------------------------
        */

        Schema::table('bagambakamo_events', function (Blueprint $table) {
            $table->unsignedBigInteger('member_id')
                ->nullable()
                ->change();

            $table->string('beneficiary_scope', 20)
                ->default('individual');

            $table->string('balance_source', 20)
                ->default('event');

            $table->string('description')
                ->nullable();

            $table->foreignId('recipient_member_id')
                ->nullable()
                ->constrained('bagambakamo_members')
                ->nullOnDelete();
        });

        /*
        |--------------------------------------------------------------------------
        | LINK EXISTING EXPENSES TO EVENTS
        |--------------------------------------------------------------------------
        |
        | One event can be funded by multiple expenses.
        | An expense can only be linked to one event.
        |
        */

        Schema::create('bagambakamo_event_expenses', function (Blueprint $table) {
            $table->id();

            $table->foreignId('event_id')
                ->constrained('bagambakamo_events')
                ->cascadeOnDelete();

            $table->foreignId('expense_id')
                ->constrained('bagambakamo_expenses')
                ->restrictOnDelete();

            $table->timestamps();

            $table->unique('expense_id');
        });

        /*
        |--------------------------------------------------------------------------
        | MEMBER DEBTS FOR GROUP EVENTS
        |--------------------------------------------------------------------------
        |
        | Records each member's agreed contribution.
        | This preserves the debt even when membership changes.
        |
        */

        Schema::create('bagambakamo_event_member_debts', function (Blueprint $table) {
            $table->id();

            $table->foreignId('event_id')
                ->constrained('bagambakamo_events')
                ->cascadeOnDelete();

            $table->foreignId('member_id')
                ->constrained('bagambakamo_members')
                ->restrictOnDelete();

            $table->decimal('amount', 12, 2);

            $table->timestamps();

            $table->unique(['event_id', 'member_id']);
        });
    }

    public function down(): void
    {
        if (
            DB::table('bagambakamo_events')
                ->whereNull('member_id')
                ->exists()
        ) {
            throw new \RuntimeException(
                'Cannot roll back group event support while group events exist.'
            );
        }

        Schema::dropIfExists('bagambakamo_event_member_debts');
        Schema::dropIfExists('bagambakamo_event_expenses');

        Schema::table('bagambakamo_events', function (Blueprint $table) {
            $table->dropForeign(['recipient_member_id']);

            $table->dropColumn([
                'beneficiary_scope',
                'balance_source',
                'description',
                'recipient_member_id',
            ]);

            $table->unsignedBigInteger('member_id')
                ->nullable(false)
                ->change();
        });
    }
};
