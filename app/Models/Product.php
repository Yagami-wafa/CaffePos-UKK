<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Product extends Model
{
    protected $fillable = [
        'name',
        'category',
        'price',
        'description',
        'image',
        'stock',
    ];

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function imageUrl(): string
    {
        if (str_starts_with($this->image, 'photo-')) {
            return 'https://images.unsplash.com/'.$this->image.'?auto=format&fit=crop&w=640&q=80';
        }

        if (filter_var($this->image, FILTER_VALIDATE_URL)) {
            return $this->image;
        }

        $url = Storage::disk('public')->url(ltrim($this->image, '/'));

        return parse_url($url, PHP_URL_PATH) ?: $url;
    }
}
