<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('visits', function (Blueprint $table) {
            $table->string('terminal_id')->nullable();
        });
        Schema::table('staff_alerts', function (Blueprint $table) {
            $table->string('terminal_id')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('visits', fn (Blueprint $table) => $table->dropColumn('terminal_id'));
        Schema::table('staff_alerts', fn (Blueprint $table) => $table->dropColumn('terminal_id'));
    }
};
