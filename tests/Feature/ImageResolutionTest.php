<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ImageResolutionTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_image_resolution_skips_missing_files_and_falls_back_to_available_images(): void
    {
        Storage::fake('public');

        $product = Product::factory()->create([
            'image' => 'products/missing.jpg',
            'images' => ['products/missing-2.jpg'],
            'image_disk' => 'public',
        ]);

        $this->assertNull($product->imageUrl());
        $this->assertSame([], $product->imageUrls());

        Storage::disk('public')->put('products/fallback.jpg', 'image');

        $product->update(['images' => ['products/missing-2.jpg', 'products/fallback.jpg']]);
        $product->refresh();

        $this->assertSame('/storage/products/fallback.jpg', $product->imageUrl());
        $this->assertSame(['/storage/products/fallback.jpg'], $product->imageUrls());

        $product->update(['image' => 'https://example.com/photo.jpg', 'images' => []]);

        $this->assertSame('https://example.com/photo.jpg', $product->imageUrl());
    }

    public function test_business_logo_resolution_skips_missing_files_and_keeps_public_assets(): void
    {
        Storage::fake('public');

        $business = Business::factory()->create(['logo' => 'businesses/missing.jpg']);

        $this->assertNull($business->logoUrl());

        Storage::disk('public')->put('businesses/logo.jpg', 'logo');

        $business->update(['logo' => 'businesses/logo.jpg']);
        $this->assertSame('/storage/businesses/logo.jpg', $business->logoUrl());

        $business->update(['logo' => '/images/default-store.svg']);
        $this->assertSame('/images/default-store.svg', $business->logoUrl());
    }

    public function test_public_home_uses_placeholder_for_missing_product_images(): void
    {
        Storage::fake('public');

        $business = Business::factory()->create(['status' => 'active']);
        $category = Category::factory()->create([
            'business_id' => $business->id,
            'name' => 'Kopi',
        ]);
        Product::factory()->create([
            'business_id' => $business->id,
            'category_id' => $category->id,
            'name' => 'Produk Tanpa File',
            'image' => 'products/missing.jpg',
            'images' => ['products/missing.jpg'],
            'image_disk' => 'public',
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Produk Tanpa File')
            ->assertDontSee('products/missing.jpg')
            ->assertSee('public-product-placeholder', false);

        Storage::disk('public')->put('products/existing.jpg', 'image');

        Product::factory()->create([
            'business_id' => $business->id,
            'category_id' => $category->id,
            'name' => 'Produk Dengan File',
            'image' => 'products/existing.jpg',
            'images' => ['products/existing.jpg'],
            'image_disk' => 'public',
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Produk Dengan File')
            ->assertSee('data-progressive-src="/storage/products/existing.jpg"', false);
    }

    public function test_explore_only_renders_business_logos_that_exist(): void
    {
        Storage::fake('public');

        $business = Business::factory()->create([
            'name' => 'Toko Logo',
            'logo' => 'businesses/missing.jpg',
            'status' => 'active',
        ]);

        $this->get(route('explore'))
            ->assertOk()
            ->assertSee('Toko Logo')
            ->assertDontSee('businesses/missing.jpg');

        Storage::disk('public')->put('businesses/logo.jpg', 'logo');
        $business->update(['logo' => 'businesses/logo.jpg']);

        $this->get(route('explore'))
            ->assertOk()
            ->assertSee('src="/storage/businesses/logo.jpg"', false);
    }
}
