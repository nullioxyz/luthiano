<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('institucional', function (Blueprint $table) {
            $table->id();
            // about, service ou luthier
            $table->string('section', 20)->index();
            $table->string('title');
            $table->text('description')->nullable();
            // Segundo texto (o luthier tem dois).
            $table->text('description_secondary')->nullable();
            $table->boolean('active')->default(true);
            $table->unsignedInteger('order')->default(0);
            $table->string('slug')->unique();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('institucional');
    }
};
