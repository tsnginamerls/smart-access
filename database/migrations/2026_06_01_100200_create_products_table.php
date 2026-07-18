<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('seller_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->foreignId('barangay_id')->constrained()->restrictOnDelete();
            $table->string('name_en');
            $table->string('name_fil')->nullable();
            $table->string('name_bisaya')->nullable();
            $table->text('description_en')->nullable();
            $table->text('description_fil')->nullable();
            $table->text('description_bisaya')->nullable();
            $table->string('story')->nullable();
            $table->decimal('price', 10, 2);
            $table->unsignedInteger('stock')->default(0);
            $table->unsignedInteger('min_order')->default(1);
            $table->unsignedInteger('max_order')->nullable();
            $table->boolean('seasonal')->default(false);
            $table->date('season_start')->nullable();
            $table->date('season_end')->nullable();
            $table->boolean('active')->default(true);
            $table->boolean('featured')->default(false);
            $table->string('thumbnail')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('product_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->unsignedTinyInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_images');
        Schema::dropIfExists('products');
    }
};
