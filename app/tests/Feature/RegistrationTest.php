<?php

namespace Tests\Feature;

use App\Models\Resident;
use App\Support\IdentifierFingerprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['safegate.hmac_key' => str_repeat('ab', 32)]);
    }

    public function test_known_and_unknown_numbers_are_checked(): void
    {
        $this->seed(\Database\Seeders\DemoResidentSeeder::class);
        $this->post('/register', ['terminal_id' => 'terminal-1', 'identifier' => '99.99.99-001.92'])->assertRedirect('/visit');
        $this->get('/visit')->assertOk()->assertSee('Toegang toegestaan');
        $this->post('/register', ['terminal_id' => 'terminal-1', 'identifier' => '99999900291'])->assertOk()->assertSee('Geen toegang.');
        $this->assertDatabaseHas('staff_alerts', ['reason' => 'Onbekend nummer aan de terminal']);
    }

    public function test_invalid_input_is_not_reflected_or_flashed(): void
    {
        $this->post('/register', ['terminal_id' => 'terminal-1', 'identifier' => 'invalid123'])->assertOk()->assertSee('ongeldig formaat')->assertDontSee('invalid123');
        $this->assertDatabaseHas('staff_alerts', ['reason' => 'Ongeldige invoer aan de terminal']);
        $this->assertNull(session()->getOldInput('identifier'));
    }

    public function test_resident_data_is_encrypted_and_only_fingerprint_is_stored(): void
    {
        $this->seed(\Database\Seeders\DemoResidentSeeder::class);
        $row = DB::table('residents')->first();
        $this->assertNotSame('Demo', $row->first_name);
        $this->assertNotSame('Inwoner', $row->last_name);
        $this->assertNotSame('Voorbeeldstraat 1, 9999 Fictiegem', $row->address);
        $this->assertSame(IdentifierFingerprint::make('99999900192'), $row->identifier_fingerprint);
        $this->assertSame('Demo', Resident::first()->first_name);
    }

    public function test_health_endpoint_responds(): void
    {
        $this->get('/health')->assertOk();
    }
}
