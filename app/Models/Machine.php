<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Machine extends Model
{
    protected $table = 'machines';

    // Hanya pakai created_at
    const UPDATED_AT = null;

    protected $fillable = [
        'machine_code',
        'machine_name',
        'location',
        'status'
    ];

    public function sparePartUsages()
    {
        return $this->hasMany(SparePartUsage::class);
    }
}
