<?php

namespace App\Modules\Address\Models;

use App\Modules\Building\Models\Building;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Address extends Model
{
    use HasUuids;

    protected $fillable = [
        'city_id',
        'district_id',
        'fias_id',
        'full_address',
        'location',
        'oktmo',
    ];

    protected $casts = [
        'city_id' => 'string',
        'district_id' => 'string',
        'fias_id' => 'string',
        'full_address' => 'string',
        'location' => 'string',
        'oktmo' => 'string',
    ];

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class);
    }

    public function buildings(): HasMany
    {
        return $this->hasMany(Building::class);
    }
}
