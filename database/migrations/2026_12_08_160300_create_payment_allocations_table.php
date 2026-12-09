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
        Schema::create('payment_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_id')->index()->constrained();
            $table->foreignId('debt_id')->index()->constrained();
            $table->integer('amount_cents');
            $table->timestamp('created_at')->nullable();
        });

        DB::statement('ALTER TABLE payment_allocations ADD CONSTRAINT payment_allocations_amount_cents_check CHECK (amount_cents > 0)');

        // The parent rows are locked before summing, so concurrent allocations cannot both fit the same remainder.
        // An unknown payment or debt is left to the foreign keys.
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION check_payment_allocation_limits() RETURNS trigger AS $$
            DECLARE
                payment_amount bigint;
                payment_member bigint;
                debt_amount bigint;
                debt_member bigint;
            BEGIN
                SELECT amount INTO payment_amount FROM payments WHERE id = NEW.payment_id FOR UPDATE;
                SELECT amount, member_id INTO debt_amount, debt_member FROM debts WHERE id = NEW.debt_id FOR UPDATE;
                SELECT subscriptions.member_id INTO payment_member
                    FROM payments JOIN subscriptions ON subscriptions.id = payments.subscription_id
                    WHERE payments.id = NEW.payment_id;

                IF payment_member <> debt_member THEN
                    RAISE EXCEPTION 'debt % belongs to a different member than payment %', NEW.debt_id, NEW.payment_id USING ERRCODE = 'check_violation';
                END IF;

                IF (SELECT sum(amount_cents) FROM payment_allocations WHERE payment_id = NEW.payment_id) > payment_amount THEN
                    RAISE EXCEPTION 'allocations exceed the amount of payment %', NEW.payment_id USING ERRCODE = 'check_violation';
                END IF;

                IF (SELECT sum(amount_cents) FROM payment_allocations WHERE debt_id = NEW.debt_id) > debt_amount THEN
                    RAISE EXCEPTION 'allocations exceed the amount of debt %', NEW.debt_id USING ERRCODE = 'check_violation';
                END IF;

                RETURN NULL;
            END;
            $$ LANGUAGE plpgsql;

            CREATE TRIGGER payment_allocations_limits
                AFTER INSERT OR UPDATE ON payment_allocations
                FOR EACH ROW EXECUTE FUNCTION check_payment_allocation_limits();
            SQL);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payment_allocations');
        DB::unprepared('DROP FUNCTION IF EXISTS check_payment_allocation_limits()');
    }
};
