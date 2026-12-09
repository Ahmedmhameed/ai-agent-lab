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
        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained();
            $table->foreignId('plan_id')->constrained();
            $table->date('start_date');
            $table->integer('price');
            $table->smallInteger('billing_interval_months');
            $table->string('status');
            // The billing run never bills a period that starts before this date.
            $table->date('billable_from');
            $table->timestamps();

            // The debts table refers to this pair, so a debt always belongs to its subscription's member.
            $table->unique(['id', 'member_id']);
        });

        DB::statement("CREATE UNIQUE INDEX subscriptions_one_current_per_member ON subscriptions (member_id) WHERE status <> 'cancelled'");
        DB::statement('ALTER TABLE subscriptions ADD CONSTRAINT subscriptions_price_check CHECK (price BETWEEN 1 AND 10000000)');
        DB::statement('ALTER TABLE subscriptions ADD CONSTRAINT subscriptions_billing_interval_months_check CHECK (billing_interval_months BETWEEN 1 AND 12)');
        DB::statement("ALTER TABLE subscriptions ADD CONSTRAINT subscriptions_status_check CHECK (status IN ('active', 'frozen', 'cancelled'))");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('subscriptions');
    }
};
