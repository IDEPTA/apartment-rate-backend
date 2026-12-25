<?php

namespace App\Modules\Building\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ManagementCompany extends Model
{
    use HasUuids;

    protected $fillable = [
        'ogrn',
        'kpp',
        'name',
    ];

    protected $casts = [
        'ogrn' => 'string',
        'kpp' => 'string',
        'name' => 'string',
    ];

    public function buildings(): HasMany
    {
        return $this->hasMany(Building::class);
    }
}
