<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class Business extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'location_name',
        'business_type',
        'phone',
        'address',
        'maps_url',
        'latitude',
        'longitude',
        'logo',
        'status',
    ];

    public function locationName(): string
    {
        return $this->location_name ?: $this->name;
    }

    public function logoUrl(): ?string
    {
        if (! is_string($this->logo) || trim($this->logo) === '') {
            return null;
        }

        $path = trim($this->logo);

        if (Str::startsWith($path, ['http://', 'https://', '//'])) {
            return $path;
        }

        if (Str::startsWith($path, '/')) {
            if (! Str::startsWith($path, '/storage/')) {
                return $path;
            }

            $storagePath = Str::after($path, '/storage/');

            return $this->logoFileExists($storagePath) ? $path : null;
        }

        return $this->logoFileExists($path) ? '/storage/'.ltrim($path, '/') : null;
    }

    private function logoFileExists(string $path): bool
    {
        try {
            return Storage::disk('public')->exists($path);
        } catch (Throwable) {
            return false;
        }
    }

    public function categories(): HasMany
    {
        return $this->hasMany(Category::class);
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function promos(): HasMany
    {
        return $this->hasMany(Promo::class);
    }

    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class);
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_roles')
            ->withPivot(['role_id']);
    }

    public function aiRecommendations(): HasMany
    {
        return $this->hasMany(AiRecommendation::class);
    }

    public function storeAnalyses(): HasMany
    {
        return $this->hasMany(StoreAnalysis::class);
    }
}
