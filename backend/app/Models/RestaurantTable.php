<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class RestaurantTable extends Model
{
    protected $guarded = [];

    protected $hidden = ['order_token'];

    // A table has many orders, linked by the table_number column
    public function orders()
    {
        return $this->hasMany(Order::class, 'table_number', 'name');
    }
}
