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
        Schema::create('members', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('email', 254);
            $table->string('phone', 30)->nullable();
            $table->string('status');
            $table->timestamps();
        });

        DB::statement('CREATE UNIQUE INDEX members_email_lower_unique ON members (lower(email))');
        DB::statement("ALTER TABLE members ADD CONSTRAINT members_status_check CHECK (status IN ('active', 'inactive'))");
        DB::statement('ALTER TABLE members ADD CONSTRAINT members_email_lowercase_check CHECK (email = lower(email))');
        DB::statement('ALTER TABLE members ADD CONSTRAINT members_name_length_check CHECK (char_length(name) BETWEEN 1 AND 120)');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('members');
    }
};
