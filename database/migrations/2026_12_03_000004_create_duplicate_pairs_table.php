<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('duplicate_pairs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lead_a_id')->constrained('leads')->cascadeOnDelete();
            $table->foreignId('lead_b_id')->constrained('leads')->cascadeOnDelete();
            $table->decimal('score', 5, 4);
            $table->json('reasons');
            $table->string('status', 16)->default('pending')->index();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();
            $table->unique(['lead_a_id', 'lead_b_id']);
        });

        Schema::create('merge_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pair_id')->nullable()->constrained('duplicate_pairs')->nullOnDelete();
            $table->foreignId('survivor_id')->constrained('leads')->cascadeOnDelete();
            $table->foreignId('loser_id')->constrained('leads')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('score', 5, 4);
            $table->json('signals');
            $table->json('loser_snapshot');
            $table->json('folded');
            $table->timestamps();
            $table->unique('loser_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('merge_logs');
        Schema::dropIfExists('duplicate_pairs');
    }
};
