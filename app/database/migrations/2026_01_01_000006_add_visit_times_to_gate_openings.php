<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('gate_openings', function (Blueprint $table) {
            $table->foreignId('visit_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->timestamp('simulated_opened_at')->nullable();
            $table->timestamp('simulated_closes_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('gate_openings', function (Blueprint $table) {
            $table->dropConstrainedForeignId('visit_id');
            $table->dropColumn(['simulated_opened_at', 'simulated_closes_at']);
        });
    }
};
