<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FeeType extends Model
{
    protected $fillable = [
        'code',
        'name',
        'billing_type',
        'nominal',
        'is_active'
    ];

    public function bill(): HasMany
    {
        return $this->hasMany(Bill::class, 'fee_type_id');
    }
}
