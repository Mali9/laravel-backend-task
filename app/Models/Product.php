<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
        'price',
        'stock',
    ];

    protected $appends = [
        'out_of_stock',
    ];

    protected $casts = [
        'price' => 'float',
        'stock' => 'integer',
    ];

    protected function outOfStock(): Attribute
    {
        return Attribute::get(fn () => $this->stock <= 0);
    }
}
