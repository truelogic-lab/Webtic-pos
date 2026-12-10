<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class MenuItem extends Model
{
    protected $guarded = [];

    protected $appends = ['image_url'];

    protected $casts = [
        'is_available' => 'boolean',
        'price' => 'decimal:2',
        'buying_price' => 'decimal:2',
    ];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function getImageUrlAttribute(): ?string
    {
        if (empty($this->image_path)) {
            return null;
        }

        try {
            return Storage::disk('public')->temporaryUrl(
                $this->image_path,
                now()->addMinutes(30)
            );
        } catch (\Throwable $e) {
            report($e);
            return null;
        }
    }
}
