<?php

namespace Tests\Feature;

use App\Models\Resident;
use App\Support\IdentifierFingerprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FictionalResidentsSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_one_thousand_fictional_residents_and_can_be_repeated(): void
    {
        config(['safegate.hmac_key' => str_repeat('ab', 32)]);
        $this->seed();
        $this->assertDatabaseCount('residents', 1000);
        $this->assertTrue(Resident::where('identifier_fingerprint', IdentifierFingerprint::make('99999900192'))->exists());
        $this->assertFalse(Resident::where('identifier_fingerprint', IdentifierFingerprint::make('99999900291'))->exists());
        $residents = Resident::all();
        $this->assertTrue($residents->every(fn ($resident) => str_ends_with($resident->address, '9999 Fictiegem')));
        $this->assertNotSame($residents[1]->first_name, DB::table('residents')->where('id', $residents[1]->id)->value('first_name'));
        $this->seed();
        $this->assertDatabaseCount('residents', 1000);
    }
}
