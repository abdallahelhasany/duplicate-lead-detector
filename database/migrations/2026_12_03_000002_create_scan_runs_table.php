<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scan_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('source', 64);
            $table->unsignedInteger('rows_total')->default(0);
            $table->unsignedInteger('leads_created')->default(0);
            $table->unsignedInteger('rows_skipped')->default(0);
            $table->unsignedInteger('pairs_found')->default(0);
            $table->json('skipped')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scan_runs');
    }
};
