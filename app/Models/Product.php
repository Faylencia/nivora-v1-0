<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class Product extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'business_id',
        'category_id',
        'sku',
        'barcode',
        'name',
        'description',
        'purchase_price',
        'selling_price',
        'unit',
        'image',
        'images',
        'image_disk',
        'is_active',
    ];

    protected $casts = [
        'purchase_price' => 'decimal:2',
        'selling_price' => 'decimal:2',
        'is_active' => 'boolean',
        'images' => 'array',
    ];

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class)->withTimestamps();
    }

    protected static function booted(): void
    {
        static::saved(function (Product $product): void {
            if ($product->category_id) {
                $product->categories()->syncWithoutDetaching([$product->category_id]);
            }
        });
    }

    public function inventories(): HasMany
    {
        return $this->hasMany(Inventory::class);
    }

    public function promos(): BelongsToMany
    {
        return $this->belongsToMany(Promo::class, 'promo_products');
    }

    public function saleItems(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    /**
     * Resolve the primary product image to a usable URL, or null when the local file is missing.
     */
    public function imageUrl(?string $path = null): ?string
    {
        if ($path !== null) {
            return $this->resolveImageUrl($path);
        }

        foreach ($this->imagePaths() as $candidate) {
            $resolved = $this->resolveImageUrl($candidate);

            if ($resolved !== null) {
                return $resolved;
            }
        }

        return null;
    }

    /**
     * @return array<int, string>
     */
    public function imageUrls(): array
    {
        return collect($this->imagePaths())
            ->map(fn (string $path): ?string => $this->resolveImageUrl($path))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @return array<int, string>
     */
    private function imagePaths(): array
    {
        $images = is_array($this->images) ? $this->images : [];
        $paths = [];

        if (is_string($this->image) && trim($this->image) !== '') {
            $paths[] = $this->image;
        }

        foreach ($images as $image) {
            if (is_string($image) && trim($image) !== '') {
                $paths[] = $image;
            }
        }

        return array_values(array_unique($paths));
    }

    private function resolveImageUrl(string $path): ?string
    {
        $path = trim($path);

        if ($path === '') {
            return null;
        }

        if (Str::startsWith($path, ['http://', 'https://', '//'])) {
            return $path;
        }

        $disk = $this->image_disk ?: 'public';

        if (Str::startsWith($path, '/')) {
            if (! Str::startsWith($path, '/storage/')) {
                return $path;
            }

            $storagePath = Str::after($path, '/storage/');

            return $this->imageFileExists($disk, $storagePath) ? $path : null;
        }

        if (config('filesystems.disks.'.$disk.'.driver') === 'local') {
            return $this->imageFileExists($disk, $path) ? '/storage/'.ltrim($path, '/') : null;
        }

        try {
            return Storage::disk($disk)->url($path);
        } catch (Throwable) {
            return null;
        }
    }

    private function imageFileExists(string $disk, string $path): bool
    {
        if (! config('filesystems.disks.'.$disk)) {
            return false;
        }

        try {
            return Storage::disk($disk)->exists($path);
        } catch (Throwable) {
            return false;
        }
    }
}
