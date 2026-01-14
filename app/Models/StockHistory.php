<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockHistory extends Model
{
    protected $table = 'stock_history';

    // Tidak pakai timestamps Laravel
    public $timestamps = false;

    protected $fillable = [
        'spare_part_id',
        'old_stock',
        'new_stock',
        'reason',
        'quantity_changed',
        'changed_by',
        'changed_date'
    ];

    public function sparePart()
    {
        return $this->belongsTo(SparePart::class);
    }
}
