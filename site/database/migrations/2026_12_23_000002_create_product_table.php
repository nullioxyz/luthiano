<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('category');
            $table->string('title', 150);
            $table->string('subtitle', 150)->nullable();
            $table->string('brand', 100)->nullable();
            $table->string('type', 60)->nullable();
            $table->text('description')->nullable();
            $table->decimal('price', 10, 2)->nullable();
            // Lista ordenada de {label, value}, sempre lida e gravada inteira.
            $table->json('specs')->nullable();
            // Selos: "Com case", "Vintage", "Peça rara"...
            $table->json('badges')->nullable();
            // Null = usa o padrão de site_setting.
            $table->unsignedTinyInteger('max_installments')->nullable();
            $table->string('payment_note')->nullable();
            // Independentes entre si: vendido continua no catálogo, inativo sai do ar.
            $table->boolean('active')->default(true);
            $table->boolean('featured')->default(false);
            $table->timestamp('sold_at')->nullable();
            $table->unsignedInteger('order')->default(0);
            $table->string('slug', 100)->unique();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['active', 'featured']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product');
    }
};
