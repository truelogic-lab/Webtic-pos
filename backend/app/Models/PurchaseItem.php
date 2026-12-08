<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class PurchaseItem extends Model
{
    protected $guarded = [];
    public function menuItem() { return $this->belongsTo(MenuItem::class); }
}
