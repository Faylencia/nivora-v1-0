<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $user = $request->user();
        $canViewCost = $user && ($user->isSuperAdmin()
            || $user->roles()->where('roles.name', 'owner')->wherePivot('business_id', $this->business_id)->exists());

        return [
            'id' => $this->id,
            'business_id' => $this->business_id,
            'category_id' => $this->category_id,
            'sku' => $this->sku,
            'barcode' => $this->barcode,
            'name' => $this->name,
            'description' => $this->description,
            'purchase_price' => $this->when($canViewCost, $this->purchase_price),
            'selling_price' => $this->selling_price,
            'unit' => $this->unit,
            'image' => $this->image,
            'image_disk' => $this->image_disk ?: 'public',
            'image_url' => $this->imageUrl(),
            'image_urls' => $this->imageUrls(),
            'is_active' => $this->is_active,
            'completed_sold_quantity' => isset($this->completed_sold_quantity) ? (int) $this->completed_sold_quantity : null,
            'category' => new CategoryResource($this->whenLoaded('category')),
            'categories' => CategoryResource::collection($this->whenLoaded('categories')),
            'category_ids' => $this->whenLoaded('categories', fn ($categories): array => $categories->modelKeys(), [$this->category_id]),
            'inventories' => InventoryResource::collection($this->whenLoaded('inventories')),
        ];
    }

    private function imageUrl(): ?string
    {
        if (! $this->image) {
            return null;
        }

        if (Str::startsWith($this->image, ['http://', 'https://', '/'])) {
            return $this->image;
        }

        $disk = $this->image_disk ?: 'public';
        if (config('filesystems.disks.'.$disk.'.driver') === 'local') {
            return '/storage/'.ltrim($this->image, '/');
        }

        return Storage::disk($disk)->url($this->image);
    }

    /**
     * @return array<int, string>
     */
    private function imageUrls(): array
    {
        $paths = $this->images ?: ($this->image ? [$this->image] : []);

        return collect($paths)
            ->map(function (string $path): ?string {
                if (Str::startsWith($path, ['http://', 'https://', '/'])) {
                    return $path;
                }

                $disk = $this->image_disk ?: 'public';

                return config('filesystems.disks.'.$disk.'.driver') === 'local'
                    ? '/storage/'.ltrim($path, '/')
                    : Storage::disk($disk)->url($path);
            })
            ->filter()
            ->values()
            ->all();
    }
}
