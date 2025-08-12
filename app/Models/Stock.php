<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Stock extends Model
{
    use HasFactory;

    public $timestamps = false;
    protected $fillable = ['product_id', 'warehouse_id', 'stock'];
    
    // Связь с продуктом

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    // Связь со складом
    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }
}
