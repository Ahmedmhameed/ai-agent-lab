<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('debts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained();
            $table->unsignedBigInteger('subscription_id');
            $table->integer('amount');
            $table->integer('amount_owed');
            $table->date('due_date');
            $table->date('period_start');
            // The period ends before this date.
            $table->date('period_end');
            $table->string('status');
            $table->timestamps();

            $table->foreign(['subscription_id', 'member_id'])->references(['id', 'member_id'])->on('subscriptions');
            // A period is billed at most once.
            $table->unique(['subscription_id', 'period_start']);
            $table->index(['member_id', 'status']);
        });

        DB::statement('ALTER TABLE debts ADD CONSTRAINT debts_amount_check CHECK (amount >= 1)');
        DB::statement('ALTER TABLE debts ADD CONSTRAINT debts_amount_owed_check CHECK (amount_owed BETWEEN 0 AND amount)');
        DB::statement("ALTER TABLE debts ADD CONSTRAINT debts_status_check CHECK (status IN ('unpaid', 'paid'))");
        DB::statement("ALTER TABLE debts ADD CONSTRAINT debts_paid_check CHECK ((status = 'paid') = (amount_owed = 0))");
        DB::statement('ALTER TABLE debts ADD CONSTRAINT debts_due_date_check CHECK (due_date = period_start)');
        DB::statement('ALTER TABLE debts ADD CONSTRAINT debts_period_check CHECK (period_end > period_start)');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('debts');
    }
};
