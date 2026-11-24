<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('category_product', function (Blueprint $table) {
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->primary(['category_id', 'product_id']);
            $table->timestamps();
        });

        DB::table('products')
            ->select(['id', 'category_id'])
            ->orderBy('id')
            ->chunkById(500, function ($products): void {
                $timestamp = now();
                DB::table('category_product')->insertOrIgnore($products->map(fn (object $product): array => [
                    'category_id' => $product->category_id,
                    'product_id' => $product->id,
                    'created_at' => $timestamp,
                    'updated_at' => $timestamp,
                ])->all());
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('category_product');
    }
};
