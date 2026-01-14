<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class SparePartUsage extends Model
{
    protected $table = 'spare_part_usage';

    // Disable updated_at, hanya pakai created_at
    const UPDATED_AT = null;

    protected $fillable = [
        'machine_id',
        'spare_part_id',
        'quantity_used',
        'usage_date',
        'notes',
        'recorded_by'
    ];

    public function machine()
    {
        return $this->belongsTo(Machine::class);
    }

    public function sparePart()
    {
        return $this->belongsTo(SparePart::class);
    }
}
