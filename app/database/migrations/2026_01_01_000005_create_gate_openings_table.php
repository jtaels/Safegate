<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gate_openings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('terminal_id');
            $table->string('gate_name');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gate_openings');
    }
};
