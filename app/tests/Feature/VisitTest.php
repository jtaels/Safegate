<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use App\Models\GateOpening;
use App\Models\User;
use Tests\TestCase;

class VisitTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['safegate.hmac_key' => str_repeat('ab', 32)]);
        $this->seed(\Database\Seeders\DemoResidentSeeder::class);
    }

    public function test_allowed_resident_can_register_one_visit(): void
    {
        $this->post('/register', ['terminal_id' => 'terminal-1', 'identifier' => '99999900192'])->assertRedirect('/visit');
        $this->post('/visit', ['waste_type' => 'glas', 'weight_kg' => '12.5'])->assertRedirect('/?terminal=terminal-1');
        $this->assertDatabaseHas('visits', ['resident_id' => DB::table('residents')->value('id'), 'waste_type' => 'glas', 'weight_kg' => 12.5]);
        $this->post('/visit', ['waste_type' => 'glas', 'weight_kg' => '12.5'])->assertRedirect('/');
        $this->assertDatabaseCount('visits', 1);
    }

    public function test_invalid_waste_and_weight_are_not_saved(): void
    {
        $this->post('/register', ['terminal_id' => 'terminal-1', 'identifier' => '99999900192']);
        $this->post('/visit', ['waste_type' => 'onbekend', 'weight_kg' => '-1'])->assertOk()->assertSee('Kies een afvalsoort');
        $this->assertDatabaseCount('visits', 0);
    }

    public function test_access_is_required_and_expires(): void
    {
        $this->get('/visit')->assertRedirect('/');
        $this->post('/visit', ['waste_type' => 'glas', 'weight_kg' => '1'])->assertRedirect('/');
        $this->post('/register', ['terminal_id' => 'terminal-1', 'identifier' => '99999900192']);
        $this->travel(6)->minutes();
        $this->post('/visit', ['waste_type' => 'glas', 'weight_kg' => '1'])->assertRedirect('/');
        $this->assertDatabaseCount('visits', 0);
    }

    public function test_cancellation_clears_access(): void
    {
        $this->post('/register', ['terminal_id' => 'terminal-1', 'identifier' => '99999900192']);
        $this->post('/visit/cancel')->assertRedirect('/');
        $this->get('/visit')->assertRedirect('/');
    }

    public function test_visits_and_alerts_are_linked_to_the_selected_terminal(): void
    {
        $this->post('/register', ['terminal_id' => 'terminal-2', 'identifier' => '99999900291'])->assertSee('Geen toegang');
        $this->assertDatabaseHas('staff_alerts', ['terminal_id' => 'terminal-2', 'reason' => 'Onbekend nummer aan de terminal']);
        $this->post('/register', ['terminal_id' => 'terminal-2', 'identifier' => '99999900192'])->assertRedirect('/visit');
        $this->get('/visit')->assertSee('Slagboom 2');
        $this->post('/visit', ['waste_type' => 'hout', 'weight_kg' => 5, 'terminal_id' => 'terminal-1'])->assertRedirect('/?terminal=terminal-2');
        $this->assertDatabaseHas('visits', ['terminal_id' => 'terminal-2', 'waste_type' => 'hout']);
        $this->get('/?terminal=terminal-2')->assertSee('Je mag doorrijden!');
    }

    public function test_unknown_terminal_is_rejected(): void
    {
        $this->post('/register', ['terminal_id' => 'terminal-99', 'identifier' => '99999900192'])->assertRedirect('/');
        $this->assertDatabaseCount('staff_alerts', 0);
        $this->get('/visit')->assertRedirect('/');
    }

    public function test_completed_visit_records_simulated_gate_times(): void
    {
        $this->travelTo(now()->startOfSecond());
        $this->post('/register', ['terminal_id' => 'terminal-2', 'identifier' => '99999900192']);
        $this->post('/visit', ['waste_type' => 'glas', 'weight_kg' => 5]);
        $opening = GateOpening::firstOrFail();
        $this->assertSame('terminal-2', $opening->terminal_id);
        $this->assertSame('Slagboom 2', $opening->gate_name);
        $this->assertSame(DB::table('visits')->value('id'), $opening->visit_id);
        $this->assertSame(now()->format('Y-m-d H:i:s'), $opening->simulated_opened_at->format('Y-m-d H:i:s'));
        $this->assertSame(now()->addSeconds(10)->format('Y-m-d H:i:s'), $opening->simulated_closes_at->format('Y-m-d H:i:s'));
        $this->assertNull($opening->user_id);
        User::create(['name' => 'Medewerker', 'email' => 'staff@example.test', 'password' => 'test-password']);
        $this->post('/medewerker/login', ['email' => 'staff@example.test', 'password' => 'test-password']);
        $this->get('/medewerker')->assertSee('sluiting voorzien')->assertSee('Slagboom 2');
        $this->travel(11)->seconds();
        $this->get('/medewerker')->assertSee('poort gesloten op');
    }

    public function test_failed_or_cancelled_visit_does_not_log_a_gate_opening(): void
    {
        $this->post('/register', ['terminal_id' => 'terminal-1', 'identifier' => '99999900291']);
        $this->post('/register', ['terminal_id' => 'terminal-1', 'identifier' => '99999900192']);
        $this->post('/visit', ['waste_type' => 'glas', 'weight_kg' => -1]);
        $this->post('/visit/cancel');
        $this->assertDatabaseCount('gate_openings', 0);
    }

    public function test_exit_closes_an_open_visit_once_and_logs_exit_gate(): void
    {
        $this->post('/register', ['terminal_id' => 'terminal-1', 'identifier' => '99999900192']);
        $this->post('/visit', ['waste_type' => 'glas', 'weight_kg' => 5]);
        $this->assertDatabaseHas('visits', ['weight_kg' => 5, 'simulated_entry_weight_kg' => 1505, 'simulated_exit_weight_kg' => null]);
        $this->post('/uitgang', ['gate_id' => 'uitgang-1', 'identifier' => '99.99.99-001.92'])->assertSee('Je mag het park verlaten');
        $this->assertNotNull(DB::table('visits')->value('exited_at'));
        $this->assertDatabaseHas('visits', ['simulated_entry_weight_kg' => 1505, 'simulated_exit_weight_kg' => 1500]);
        $this->assertDatabaseHas('gate_openings', ['terminal_id' => 'uitgang-1', 'direction' => 'uitgang', 'gate_name' => 'Uitgang 1']);
        $this->post('/uitgang', ['gate_id' => 'uitgang-1', 'identifier' => '99999900192'])->assertSee('Geen open bezoek gevonden');
        $this->assertDatabaseCount('gate_openings', 2);
    }

    public function test_exit_rejects_unknown_numbers_and_invalid_gates(): void
    {
        $this->post('/uitgang', ['gate_id' => 'uitgang-1', 'identifier' => '99999900291'])->assertSee('Geen open bezoek gevonden');
        $this->post('/uitgang', ['gate_id' => 'terminal-1', 'identifier' => '99999900192'])->assertSee('Ongeldige invoer');
        $this->assertDatabaseCount('gate_openings', 0);
    }
}
