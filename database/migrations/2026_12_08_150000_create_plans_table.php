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
        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('description', 1000)->nullable();
            $table->integer('price');
            $table->smallInteger('billing_interval_months');
            $table->string('status');
            $table->timestamps();
        });

        DB::statement('CREATE UNIQUE INDEX plans_name_lower_unique ON plans (lower(name))');
        DB::statement('ALTER TABLE plans ADD CONSTRAINT plans_name_length_check CHECK (char_length(name) BETWEEN 1 AND 120)');
        DB::statement('ALTER TABLE plans ADD CONSTRAINT plans_price_check CHECK (price BETWEEN 1 AND 10000000)');
        DB::statement('ALTER TABLE plans ADD CONSTRAINT plans_billing_interval_months_check CHECK (billing_interval_months BETWEEN 1 AND 12)');
        DB::statement("ALTER TABLE plans ADD CONSTRAINT plans_status_check CHECK (status IN ('active', 'inactive'))");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('plans');
    }
};
