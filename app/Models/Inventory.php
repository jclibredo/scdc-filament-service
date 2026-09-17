<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Inventory extends Model
{
    use HasFactory;

    protected $fillable = [
        'itemcode',
        'treshold',
        'unit',
        'brand',
        'name',
        'category',
        'description',
    ];

    protected $casts = [
        'treshold' => 'integer',
        'unit'     => 'integer',
    ];

    public function unitCategory(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'unit', 'id');
    }


    public function typeCategory(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category', 'id');
    }
}
