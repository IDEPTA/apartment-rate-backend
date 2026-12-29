<?php

namespace App\Modules\Address\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Region extends Model
{
    use HasUuids;

    protected $fillable = [
        'name',
        'fias_id',
    ];

    public function cities(): HasMany
    {
        return $this->hasMany(City::class);
    }
}
