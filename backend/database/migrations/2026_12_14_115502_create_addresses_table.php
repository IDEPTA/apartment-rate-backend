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
        Schema::create('addresses', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('city_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignUuid('district_id')->nullable()->constrained()->nullOnDelete();
            $table->uuid('fias_id')->nullable()->unique();
            $table->text('full_address');
            $table->string('oktmo', 11)->nullable()->index();
            $table->timestamps();

            $table->index('city_id');
            $table->index('district_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('addresses');
    }
};
