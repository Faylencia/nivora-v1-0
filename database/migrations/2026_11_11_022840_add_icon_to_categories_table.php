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
        Schema::table('categories', function (Blueprint $table): void {
            $table->string('icon', 50)->nullable()->after('description');
        });

        DB::table('categories')
            ->whereNotNull('business_id')
            ->orderBy('id')
            ->get(['id', 'name'])
            ->each(function (object $category): void {
                $normalizedName = mb_strtolower(trim($category->name));
                $globalCategoryId = DB::table('categories')
                    ->whereNull('business_id')
                    ->whereRaw('LOWER(name) = ?', [$normalizedName])
                    ->value('id');

                if ($globalCategoryId) {
                    DB::table('products')
                        ->where('category_id', $category->id)
                        ->update(['category_id' => $globalCategoryId]);
                    DB::table('categories')->where('id', $category->id)->delete();

                    return;
                }

                DB::table('categories')
                    ->where('id', $category->id)
                    ->update(['business_id' => null]);
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table): void {
            $table->dropColumn('icon');
        });
    }
};
