<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Http\Resources\ProductResource;
use App\Models\Category;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class ProductController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $business = $this->business($request);
        $perPage = min(100, max(1, $request->integer('limit', 20)));
        $query = $business->products()->with(['category', 'categories']);

        if ($request->filled('search')) {
            $search = (string) $request->string('search');
            $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%")
                    ->orWhere('barcode', 'like', "%{$search}%");
            });
        }

        if ($request->filled('category_id')) {
            $categoryId = $request->integer('category_id');
            $query->whereHas('categories', fn (Builder $categoryQuery) => $categoryQuery->whereKey($categoryId));
        }

        $products = $query->latest('id')->paginate($perPage);

        return $this->success([
            'items' => ProductResource::collection($products->items()),
            'pagination' => [
                'page' => $products->currentPage(),
                'limit' => $products->perPage(),
                'total' => $products->total(),
            ],
        ], 'Products retrieved successfully');
    }

    public function store(StoreProductRequest $request): JsonResponse
    {
        $business = $this->business($request);
        $data = $request->validated();

        $categoryIds = array_map('intval', $data['category_ids'] ?? [$data['category_id']]);
        $validCategoryCount = Category::query()->whereIn('id', $categoryIds)->whereNull('business_id')->count();
        if ($validCategoryCount !== count(array_unique($categoryIds))) {
            return response()->json(['success' => false, 'message' => 'Pilih kategori platform yang telah dibuat oleh Super Admin.'], 422);
        }
        $data['category_id'] = $categoryIds[0];
        unset($data['category_ids']);

        if ($business->products()->where('sku', $data['sku'])->exists()) {
            return response()->json(['success' => false, 'message' => 'SKU already exists for this business.'], 409);
        }

        $hasActiveBusinessLocation = false;
        if (isset($data['business_id'])) {
            $hasActiveBusinessLocation = $business->id === (int) $data['business_id'] && $business->status === 'active';

            if (! $hasActiveBusinessLocation) {
                return response()->json(['success' => false, 'message' => 'Lokasi toko tidak sesuai dengan konteks aktif.'], 422);
            }
        }

        $initialStock = (int) ($data['initial_stock'] ?? 0);
        $minimumStock = (int) ($data['minimum_stock'] ?? 0);
        unset($data['business_id'], $data['outlet_id'], $data['initial_stock'], $data['minimum_stock']);

        $uploadedPhotos = collect($request->file('photos', []))->filter()->values();
        if ($request->hasFile('photo')) {
            $uploadedPhotos->prepend($request->file('photo'));
        }
        unset($data['photo'], $data['photos']);
        $photoDisk = config('filesystems.product_image_disk', 'public');
        $photoPaths = [];
        foreach ($uploadedPhotos as $uploadedPhoto) {
            $photoPath = $uploadedPhoto->store('products/'.$business->id, $photoDisk);
            if (! $photoPath) {
                Storage::disk($photoDisk)->delete($photoPaths);

                return response()->json(['success' => false, 'message' => 'Foto produk gagal disimpan. Silakan coba lagi.'], 500);
            }

            $photoPaths[] = $photoPath;
        }

        if ($photoPaths !== []) {
            $data['image'] = $photoPaths[0];
            $data['images'] = $photoPaths;
            $data['image_disk'] = $photoDisk;
        }
        $data['unit'] = $data['unit'] ?: 'pcs';

        try {
            $product = DB::transaction(function () use ($business, $data, $categoryIds, $hasActiveBusinessLocation, $initialStock, $minimumStock, $request): Product {
                $product = $business->products()->create($data);
                $product->categories()->sync($categoryIds);

                if ($hasActiveBusinessLocation) {
                    $inventory = Inventory::create([
                        'product_id' => $product->id,
                        'business_id' => $business->id,
                        'stock' => $initialStock,
                        'minimum_stock' => $minimumStock,
                    ]);

                    if ($initialStock > 0) {
                        StockMovement::create([
                            'inventory_id' => $inventory->id,
                            'user_id' => $request->user()->id,
                            'type' => 'adjustment',
                            'quantity' => $initialStock,
                            'stock_before' => 0,
                            'stock_after' => $initialStock,
                            'notes' => 'Stok awal produk',
                        ]);
                    }
                }

                return $product;
            });
        } catch (Throwable $exception) {
            if ($photoPaths !== []) {
                Storage::disk($photoDisk)->delete($photoPaths);
            }

            throw $exception;
        }

        return $this->success(new ProductResource($product->load(['category', 'categories'])), 'Product created successfully', 201);
    }

    public function show(Request $request, Product $product): JsonResponse
    {
        $business = $this->business($request);
        abort_unless($product->business_id === $business->id, 404);

        $product->load(['category', 'categories', 'inventories.outlet'])
            ->loadSum(['saleItems as completed_sold_quantity' => fn (Builder $query) => $query->whereHas('sale', fn (Builder $saleQuery) => $saleQuery->where('status', 'completed'))], 'quantity');

        return $this->success(new ProductResource($product), 'Product retrieved successfully');
    }

    public function update(UpdateProductRequest $request, Product $product): JsonResponse
    {
        $business = $this->business($request);
        abort_unless($product->business_id === $business->id, 404);

        $data = $request->validated();
        if (array_key_exists('unit', $data) && ! $data['unit']) {
            $data['unit'] = 'pcs';
        }

        $categoryIds = null;
        if (isset($data['category_ids']) || isset($data['category_id'])) {
            $categoryIds = array_map('intval', $data['category_ids'] ?? [$data['category_id']]);
            $validCategoryCount = Category::query()->whereIn('id', $categoryIds)->whereNull('business_id')->count();
            if ($validCategoryCount !== count(array_unique($categoryIds))) {
                return response()->json(['success' => false, 'message' => 'Pilih kategori platform yang telah dibuat oleh Super Admin.'], 422);
            }

            $data['category_id'] = $categoryIds[0];
            unset($data['category_ids']);
        }

        if (isset($data['sku']) && $business->products()->where('sku', $data['sku'])->whereKeyNot($product->id)->exists()) {
            return response()->json(['success' => false, 'message' => 'SKU already exists for this business.'], 409);
        }

        $oldImage = $product->image;
        $oldImageDisk = $product->image_disk ?: 'public';
        $oldImages = $product->images ?: ($oldImage ? [$oldImage] : []);
        $uploadedPhoto = $request->file('photo');
        $uploadedPhotos = collect($request->file('photos', []))->filter()->values();
        unset($data['photo'], $data['photos']);

        $newImagePath = null;
        $newImagePaths = [];
        $newImageDisk = config('filesystems.product_image_disk', 'public');
        if ($uploadedPhoto) {
            $newImagePath = $uploadedPhoto->store('products/'.$business->id, $newImageDisk);
            if (! $newImagePath) {
                return response()->json(['success' => false, 'message' => 'Foto produk gagal disimpan. Silakan coba lagi.'], 500);
            }

            $data['image'] = $newImagePath;
            $data['image_disk'] = $newImageDisk;
            $data['images'] = [$newImagePath];
        } elseif ($uploadedPhotos->isNotEmpty()) {
            foreach ($uploadedPhotos as $photo) {
                $photoPath = $photo->store('products/'.$business->id, $newImageDisk);
                if (! $photoPath) {
                    Storage::disk($newImageDisk)->delete($newImagePaths);

                    return response()->json(['success' => false, 'message' => 'Foto produk gagal disimpan. Silakan coba lagi.'], 500);
                }

                $newImagePaths[] = $photoPath;
            }

            $currentImages = $product->images ?: ($oldImage ? [$oldImage] : []);
            $data['images'] = array_values(array_unique([...$currentImages, ...$newImagePaths]));
            if (! $oldImage) {
                $data['image'] = $newImagePaths[0];
            }
            $data['image_disk'] = $newImageDisk;
        } elseif ($request->boolean('remove_photo')) {
            $data['image'] = null;
            $data['images'] = [];
            $data['image_disk'] = 'public';
        }

        unset($data['remove_photo']);
        try {
            $product->update($data);
            if ($categoryIds !== null) {
                $product->categories()->sync($categoryIds);
            }
        } catch (Throwable $exception) {
            if ($newImagePath || $newImagePaths !== []) {
                Storage::disk($newImageDisk)->delete(array_filter([$newImagePath, ...$newImagePaths]));
            }

            throw $exception;
        }

        if ($uploadedPhoto) {
            $oldImages = array_filter($oldImages, fn (string $path): bool => ! Str::startsWith($path, ['http://', 'https://', '/']));
            Storage::disk($oldImageDisk)->delete($oldImages);
        } elseif ($request->boolean('remove_photo')) {
            $oldImages = array_filter($oldImages, fn (string $path): bool => ! Str::startsWith($path, ['http://', 'https://', '/']));
            Storage::disk($oldImageDisk)->delete($oldImages);
        }

        return $this->success(new ProductResource($product->fresh()->load(['category', 'categories'])), 'Product updated successfully');
    }

    public function destroy(Request $request, Product $product): JsonResponse
    {
        $business = $this->business($request);
        abort_unless($product->business_id === $business->id, 404);
        $product->update(['is_active' => false]);

        return $this->success(null, 'Product deactivated successfully');
    }
}
