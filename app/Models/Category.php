<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
// use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
        'cat',    // 🟢 Added
        'status', // 🟢 Added
    ];

    protected $casts = [
        'status' => 'boolean', // 🟢 Forces 1/0 from DB to be true/false in PHP
    ];

    /**
     * Get the assets belonging to this category.
     */
    public function SubConEmployee()
    {
        return $this->hasMany(Employee::class, 'partners', 'id');
    }
}
