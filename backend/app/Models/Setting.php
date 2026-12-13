<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Setting extends Model
{
    protected $guarded = [];

    protected $hidden = ['public_order_token'];

    protected $appends = ['logo_url'];

    public function getLogoUrlAttribute(): ?string
    {
        if (empty($this->logo_path)) {
            return null;
        }

        try {
            return Storage::disk('public')->temporaryUrl(
                $this->logo_path,
                now()->addMinutes(30)
            );
        } catch (\Throwable $e) {
            report($e);
            return null;
        }
    }
}
