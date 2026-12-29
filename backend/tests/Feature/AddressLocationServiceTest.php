<?php

namespace Tests\Feature;

use App\Integrations\Dadata\DadataService;
use App\Modules\Address\Models\Address;
use App\Modules\Address\Services\AddressLocationService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use PHPUnit\Framework\MockObject\MockObject;
use Tests\TestCase;

class AddressLocationServiceTest extends TestCase
{
    private Address $address;

    private DadataService&MockObject $dadata;

    private AddressLocationService $service;

    protected function setUp(): void
    {
        parent::setUp();

        config(['database.connections.address_test' => ['driver' => 'sqlite', 'database' => ':memory:']]);
        Schema::connection('address_test')->create('addresses', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->text('full_address');
            $table->uuid('fias_id')->nullable();
            $table->text('location')->nullable();
            $table->timestamps();
        });

        $this->address = (new Address)->setConnection('address_test');
        $this->address->fill(['full_address' => 'г Ростов-на-Дону, ул Пушкинская, д 10', 'fias_id' => (string) Str::uuid()]);
        $this->address->saveQuietly();
        $this->dadata = $this->createMock(DadataService::class);
        $this->service = new AddressLocationService($this->dadata);
    }

    public function test_it_saves_coordinates_and_reuses_them_on_the_next_call(): void
    {
        $this->dadata->expects($this->once())->method('findAddressCoordinates')
            ->with($this->address->full_address, $this->address->fias_id)
            ->willReturn(['latitude' => 47.222345, 'longitude' => 39.712345]);

        $resolved = $this->service->resolve($this->address);
        $stored = $this->address->fresh();

        $this->assertSame('SRID=4326;POINT(39.712345 47.222345)', $resolved->location);
        $this->assertSame($resolved->location, $stored->location);
        $this->assertSame($stored, $this->service->resolve($stored));
    }

    public function test_it_leaves_location_empty_when_no_coordinates_are_found(): void
    {
        $this->dadata->expects($this->once())->method('findAddressCoordinates')
            ->with($this->address->full_address, $this->address->fias_id)->willReturn(null);

        $this->assertNull($this->service->resolve($this->address)->location);
        $this->assertNull($this->address->fresh()->location);
    }

    public function test_it_preserves_a_location_saved_during_lookup(): void
    {
        $existing = 'SRID=4326;POINT(39.71 47.22)';
        $this->dadata->expects($this->once())->method('findAddressCoordinates')->willReturnCallback(function () use ($existing) {
            $this->address->newQuery()->whereKey($this->address->getKey())->update(['location' => $existing]);

            return ['latitude' => 47.23, 'longitude' => 39.72];
        });

        $this->assertSame($existing, $this->service->resolve($this->address)->location);
        $this->assertSame($existing, $this->address->fresh()->location);
    }
}
