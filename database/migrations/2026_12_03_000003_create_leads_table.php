<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leads', function (Blueprint $table) {
            $table->id();
            $table->string('source', 64)->index();
            $table->string('name')->nullable();
            $table->string('company')->nullable();
            $table->string('email')->nullable();
            $table->string('phone', 64)->nullable();
            $table->string('phone_key', 32)->nullable()->index();
            $table->string('email_key')->nullable()->index();
            $table->string('email_domain')->nullable()->index();
            $table->string('company_key')->nullable()->index();
            $table->string('status', 16)->default('active')->index();
            $table->foreignId('merged_into_id')->nullable()->constrained('leads')->nullOnDelete();
            $table->timestamp('merged_at')->nullable();
            $table->foreignId('scan_run_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('lead_aliases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lead_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 16);
            $table->string('value');
            $table->foreignId('from_lead_id')->nullable()->constrained('leads')->nullOnDelete();
            $table->timestamps();
            $table->unique(['lead_id', 'kind', 'value']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lead_aliases');
        Schema::dropIfExists('leads');
    }
};
