<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('site_setting', function (Blueprint $table) {
            // Registro único: ver SiteSetting::current().
            $table->id();
            $table->string('meta_title')->nullable();
            $table->text('meta_description')->nullable();
            $table->string('hero_title', 150)->nullable();
            $table->text('hero_description')->nullable();
            $table->string('whatsapp', 20)->nullable();
            $table->string('instagram', 100)->nullable();
            $table->text('address')->nullable();
            $table->text('business_hours')->nullable();
            // Condições padrão, com ajuste opcional por produto.
            $table->unsignedTinyInteger('max_installments')->default(10);
            $table->boolean('interest_free')->default(true);
            $table->string('payment_note')->nullable();
            $table->unsignedTinyInteger('warranty_months')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site_setting');
    }
};
