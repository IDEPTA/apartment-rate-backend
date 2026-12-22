<?php

namespace App\Modules\Address\Models;

use App\Modules\Building\Models\Building;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Address extends Model
{
    use HasUuids;

    protected $fillable = [
        'fias_id',
        'full_address',
        'oktmo',
    ];

    public function buildings(): HasMany
    {
        return $this->hasMany(Building::class);
    }
}
