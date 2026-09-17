<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvenIn extends Model
{
    use HasFactory;

    /**
     * Explicitly map to table name 'inven_in'.
     *
     * @var string
     */
    protected $table = 'inven_in';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'itemcode',
        'origin',
        'qty',
        'serial_num',
        'ps',
        'ts',
        'origin_type',
        'purchasedetails',
        'po',
        'mr',
        'remarks',
        'status',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected $casts = [
        'qty'    => 'integer',
        'status' => 'boolean',
    ];

    public function itemInventory(): BelongsTo
    {
        return $this->belongsTo(Inventory::class, 'itemcode', 'itemcode');
    }
}
