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
        Schema::create('place_categories', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->text('code')->unique();
            $table->timestamps();
        });

        Schema::create('brands', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->text('name')->unique();
            $table->timestamps();
        });

        Schema::create('places', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('osm_type', 8);
            $table->bigInteger('osm_id');
            $table->unique(['osm_type', 'osm_id']);
            $table->foreignUuid('place_category_id')->constrained()->restrictOnDelete();
            $table->foreignUuid('brand_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUuid('address_id')->nullable()->constrained()->nullOnDelete();
            $table->text('name')->nullable();
            $table->geography('location', subtype: 'point', srid: 4326);
            $table->spatialIndex('location');
            $table->boolean('is_active')->default(true);
            $table->index('place_category_id');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('places');
        Schema::dropIfExists('brands');
        Schema::dropIfExists('place_categories');
    }
};
