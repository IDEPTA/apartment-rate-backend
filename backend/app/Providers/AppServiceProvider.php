<?php

namespace App\Providers;

use App\Modules\Address\Models\Address;
use App\Modules\Address\Models\City;
use App\Modules\Address\Models\District;
use App\Modules\Address\Models\Region;
use App\Modules\Building\Models\Building;
use App\Modules\Building\Models\ManagementCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $invalidate = static function (Model $record): void {
            $record->getConnection()->afterCommit(fn () => Redis::set('housing:version', (string) Str::uuid()));
        };

        foreach ([Region::class, City::class, District::class, Address::class, Building::class, ManagementCompany::class] as $model) {
            $model::saved($invalidate);
            $model::deleted($invalidate);
        }
    }
}
