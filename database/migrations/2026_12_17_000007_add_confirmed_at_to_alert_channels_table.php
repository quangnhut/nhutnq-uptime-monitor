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
        Schema::table('alert_channels', function (Blueprint $table) {
            $table->timestamp('confirmed_at')->nullable();
        });

        // Channels from before this rule keep working.
        DB::table('alert_channels')->update(['confirmed_at' => now()]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('alert_channels', function (Blueprint $table) {
            $table->dropColumn('confirmed_at');
        });
    }
};
