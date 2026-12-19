<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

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
            'image_url' => $this->resource->imageUrl(),
            'image_urls' => $this->resource->imageUrls(),
            'is_active' => $this->is_active,
            'completed_sold_quantity' => isset($this->completed_sold_quantity) ? (int) $this->completed_sold_quantity : null,
            'category' => new CategoryResource($this->whenLoaded('category')),
            'categories' => CategoryResource::collection($this->whenLoaded('categories')),
            'category_ids' => $this->whenLoaded('categories', fn ($categories): array => $categories->modelKeys(), [$this->category_id]),
            'inventories' => InventoryResource::collection($this->whenLoaded('inventories')),
        ];
    }
}
