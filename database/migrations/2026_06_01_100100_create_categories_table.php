<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name_en');
            $table->string('name_fil')->nullable();
            $table->string('name_bisaya')->nullable();
            $table->string('slug')->unique();
            $table->string('icon')->nullable();
            $table->enum('type', ['delicacy', 'handicraft', 'produce', 'other'])->default('other');
            $table->boolean('active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('categories');
    }
};
