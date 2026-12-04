<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('visits', function (Blueprint $table) {
            $table->decimal('simulated_entry_weight_kg', 7, 1)->nullable();
            $table->decimal('simulated_exit_weight_kg', 7, 1)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('visits', fn (Blueprint $table) => $table->dropColumn(['simulated_entry_weight_kg', 'simulated_exit_weight_kg']));
    }
};
