<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class SparePart extends Model
{
    protected $table = 'spare_parts';

    // Kolom timestamp custom: last_updated
    const CREATED_AT = null;
    const UPDATED_AT = 'last_updated';

    protected $fillable = [
        'part_code',
        'part_name',
        'category',
        'current_stock',
        'minimum_stock',
        'price'
    ];

    public function usages()
    {
        return $this->hasMany(SparePartUsage::class);
    }
}
