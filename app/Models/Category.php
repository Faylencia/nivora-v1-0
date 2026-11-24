<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Category extends Model
{
    use HasFactory;

    public const ICON_OPTIONS = [
        'package' => 'Umum / Produk',
        'coffee' => 'Minuman',
        'bowl-hot' => 'Makanan',
        'leaf' => 'Buah & Sayur',
        'closet' => 'Busana',
        'brush' => 'Kecantikan',
        'mobile-alt' => 'Elektronik',
        'home-alt-2' => 'Rumah & Peralatan',
    ];

    public $timestamps = false;

    protected $fillable = [
        'business_id',
        'name',
        'description',
        'icon',
        'icon_url',
    ];

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class)->withTimestamps();
    }
}
