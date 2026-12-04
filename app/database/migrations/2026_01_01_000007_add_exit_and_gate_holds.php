<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('visits', function (Blueprint $table) {
            $table->timestamp('exited_at')->nullable();
        });
        // MySQL vereist een index voor de bestaande foreign key voordat de unieke index verdwijnt.
        Schema::table('gate_openings', function (Blueprint $table) {
            $table->index('visit_id');
        });
        Schema::table('gate_openings', function (Blueprint $table) {
            $table->dropUnique(['visit_id']);
            $table->string('direction')->default('ingang');
            $table->string('action')->default('manual');
        });
        Schema::create('gate_holds', function (Blueprint $table) {
            $table->string('gate_id')->primary();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gate_holds');
        Schema::table('gate_openings', function (Blueprint $table) {
            $table->dropColumn(['direction', 'action']);
        });
        Schema::table('visits', fn (Blueprint $table) => $table->dropColumn('exited_at'));
    }
};
