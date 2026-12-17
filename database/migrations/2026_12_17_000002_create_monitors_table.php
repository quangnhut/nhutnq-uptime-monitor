<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('monitors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->index()->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('url', 2048);
            $table->unsignedInteger('interval_seconds')->default(60);
            $table->unsignedSmallInteger('timeout_seconds')->default(10);
            $table->unsignedSmallInteger('expected_status')->default(200);
            $table->boolean('is_active')->default(true);
            $table->string('status')->default('pending');
            $table->unsignedInteger('consecutive_failures')->default(0);
            // Never null: a null value would not match "next_check_at <= now()",
            // so the monitor would never be checked.
            $table->timestamp('next_check_at')->useCurrent();
            $table->timestamps();

            $table->index(['is_active', 'next_check_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('monitors');
    }
};
