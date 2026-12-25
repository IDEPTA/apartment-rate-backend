<?php

namespace App\Modules\Address\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class District extends Model
{
    use HasUuids;

    protected $fillable = [
        'city_id',
        'name',
        'fias_id',
    ];

    protected $casts = [
        'city_id' => 'string',
        'name' => 'string',
        'fias_id' => 'string',
    ];

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(Address::class);
    }
}
