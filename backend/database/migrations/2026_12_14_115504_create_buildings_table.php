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
        Schema::create('buildings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('gis_id')->unique();
            $table->foreignUuid('address_id')->constrained()->restrictOnDelete();
            $table->foreignUuid('management_company_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 100);
            $table->string('condition', 100)->nullable();
            $table->string('management_method')->nullable();
            $table->text('cadastral_number')->nullable();
            $table->decimal('total_area', 16, 4)->nullable();
            $table->decimal('living_area', 16, 4)->nullable();
            $table->boolean('is_regional_dormitory')->nullable();
            $table->boolean('is_municipal_dormitory')->nullable();
            $table->string('dormitory_type')->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();

            $table->index('address_id');
            $table->index('management_company_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('buildings');
    }
};
