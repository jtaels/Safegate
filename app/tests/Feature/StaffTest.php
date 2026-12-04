<?php

namespace Tests\Feature;

use App\Models\StaffAlert;
use App\Models\User;
use App\Models\GateOpening;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StaffTest extends TestCase
{
    use RefreshDatabase;

    public function test_alerts_are_protected_and_can_be_resolved(): void
    {
        User::create(['name' => 'Medewerker', 'email' => 'medewerker@example.test', 'password' => 'test-password']);
        $alert = StaffAlert::create(['reason' => 'Onbekend nummer aan de terminal']);
        $this->get('/medewerker')->assertOk()->assertDontSee('Onbekend nummer aan de terminal');
        $this->post('/medewerker/meldingen/'.$alert->id.'/afhandelen')->assertForbidden();
        $this->post('/medewerker/login', ['email' => 'medewerker@example.test', 'password' => 'fout'])->assertRedirect('/medewerker');
        $this->get('/medewerker')->assertDontSee('Onbekend nummer aan de terminal');
        $this->post('/medewerker/login', ['email' => 'medewerker@example.test', 'password' => 'test-password'])->assertRedirect('/medewerker');
        $this->get('/medewerker')->assertSee('Onbekend nummer aan de terminal');
        $this->post('/medewerker/meldingen/'.$alert->id.'/afhandelen')->assertRedirect('/medewerker');
        $this->get('/medewerker')->assertDontSee('Onbekend nummer aan de terminal');
        $this->post('/medewerker/logout')->assertRedirect('/medewerker');
        $this->post('/medewerker/meldingen/'.$alert->id.'/afhandelen')->assertForbidden();
    }

    public function test_separate_accounts_can_log_in_and_session_expires(): void
    {
        User::create(['name' => 'Eerste', 'email' => 'eerste@example.test', 'password' => 'eerste-password']);
        User::create(['name' => 'Tweede', 'email' => 'tweede@example.test', 'password' => 'tweede-password']);
        $this->post('/medewerker/login', ['email' => 'eerste@example.test', 'password' => 'eerste-password']);
        $this->get('/medewerker')->assertSee('Eerste');
        $this->post('/medewerker/logout');
        $this->post('/medewerker/login', ['email' => 'tweede@example.test', 'password' => 'tweede-password']);
        $this->get('/medewerker')->assertSee('Tweede');
        $this->travel(31)->minutes();
        $this->get('/medewerker')->assertSee('Medewerker aanmelden')->assertDontSee('Medewerkerpaneel');
    }

    public function test_create_staff_command_requires_unique_email_and_matching_passwords(): void
    {
        $this->artisan('safegate:medewerker-aanmaken')
            ->expectsQuestion('Naam van de medewerker', 'Demo')
            ->expectsQuestion('E-mailadres', 'DEMO@example.test')
            ->expectsQuestion('Wachtwoord (minimaal 12 tekens)', 'lange-test-wachtwoord')
            ->expectsQuestion('Herhaal het wachtwoord', 'lange-test-wachtwoord')
            ->assertExitCode(0);
        $user = User::where('email', 'demo@example.test')->firstOrFail();
        $this->assertTrue(password_verify('lange-test-wachtwoord', $user->password));
        $this->artisan('safegate:medewerker-aanmaken')
            ->expectsQuestion('Naam van de medewerker', 'Demo 2')
            ->expectsQuestion('E-mailadres', 'demo@example.test')
            ->expectsQuestion('Wachtwoord (minimaal 12 tekens)', 'lange-test-wachtwoord')
            ->expectsQuestion('Herhaal het wachtwoord', 'anders')
            ->assertExitCode(1);
        $this->assertDatabaseCount('users', 1);
    }

    public function test_only_administrators_can_create_accounts_in_portal(): void
    {
        $staff = User::create(['name' => 'Medewerker', 'email' => 'staff@example.test', 'password' => 'test-password']);
        $admin = User::create(['name' => 'Beheerder', 'email' => 'admin@example.test', 'password' => 'test-password']);
        $admin->role = 'administrator';
        $admin->save();
        $data = ['name' => 'Nieuwe', 'email' => 'NIEUWE@example.test', 'role' => 'medewerker', 'password' => 'sterk-wachtwoord', 'password_confirmation' => 'sterk-wachtwoord'];

        $this->get('/medewerker/gebruikers/nieuw')->assertForbidden();
        $this->post('/medewerker/gebruikers', $data)->assertForbidden();
        $this->post('/medewerker/login', ['email' => $staff->email, 'password' => 'test-password']);
        $this->get('/medewerker')->assertDontSee('Gebruiker aanmaken');
        $this->get('/medewerker/gebruikers/nieuw')->assertForbidden();
        $this->post('/medewerker/gebruikers', $data)->assertForbidden();
        $this->assertDatabaseCount('users', 2);
        $this->post('/medewerker/logout');

        $this->post('/medewerker/login', ['email' => $admin->email, 'password' => 'test-password']);
        $this->get('/medewerker')->assertSee('Gebruiker aanmaken');
        $this->get('/medewerker/gebruikers/nieuw')->assertOk();
        $this->post('/medewerker/gebruikers', $data)->assertRedirect('/medewerker');
        $created = User::where('email', 'nieuwe@example.test')->firstOrFail();
        $this->assertSame('medewerker', $created->role);
        $this->assertTrue(password_verify('sterk-wachtwoord', $created->password));
        $this->post('/medewerker/gebruikers', $data)->assertSessionHasErrors('email');
        $this->post('/medewerker/gebruikers', [...$data, 'email' => 'tweede@example.test', 'role' => 'root'])->assertSessionHasErrors('role');
        $this->assertDatabaseCount('users', 3);
    }

    public function test_administrator_can_create_another_administrator(): void
    {
        $this->artisan('safegate:medewerker-aanmaken', ['--administrator' => true])
            ->expectsQuestion('Naam van de medewerker', 'Beheerder')
            ->expectsQuestion('E-mailadres', 'admin@example.test')
            ->expectsQuestion('Wachtwoord (minimaal 12 tekens)', 'lange-test-wachtwoord')
            ->expectsQuestion('Herhaal het wachtwoord', 'lange-test-wachtwoord')
            ->assertExitCode(0);
        $this->assertDatabaseHas('users', ['email' => 'admin@example.test', 'role' => 'administrator']);
    }

    public function test_staff_can_simulate_opening_a_gate_and_action_is_recorded(): void
    {
        $user = User::create(['name' => 'Demo medewerker', 'email' => 'staff@example.test', 'password' => 'test-password']);
        $this->post('/medewerker/slagbomen/terminal-2/openen')->assertForbidden();
        $this->assertDatabaseCount('gate_openings', 0);
        $this->post('/medewerker/login', ['email' => $user->email, 'password' => 'test-password']);
        $this->post('/medewerker/slagbomen/terminal-99/openen')->assertNotFound();
        $this->assertDatabaseCount('gate_openings', 0);
        $this->travelTo(now()->startOfSecond());
        $this->post('/medewerker/slagbomen/terminal-2/openen')->assertRedirect('/medewerker')->assertSessionHas('notice');
        $this->assertDatabaseHas('gate_openings', ['user_id' => $user->id, 'terminal_id' => 'terminal-2', 'gate_name' => 'Slagboom 2']);
        $opening = GateOpening::firstOrFail();
        $this->assertSame(now()->format('Y-m-d H:i:s'), $opening->simulated_opened_at->format('Y-m-d H:i:s'));
        $this->assertSame(now()->addSeconds(10)->format('Y-m-d H:i:s'), $opening->simulated_closes_at->format('Y-m-d H:i:s'));
        $this->get('/medewerker')->assertSee('handmatig door Demo medewerker')->assertSee('sluiting voorzien');
        $this->travel(11)->seconds();
        $this->get('/medewerker')->assertSee('poort gesloten op');
        $this->travel(31)->minutes();
        $this->post('/medewerker/slagbomen/terminal-1/openen')->assertForbidden();
        $this->assertDatabaseCount('gate_openings', 1);
    }

    public function test_only_administrator_can_hold_and_release_an_exit_gate(): void
    {
        User::create(['name' => 'Medewerker', 'email' => 'staff@example.test', 'password' => 'test-password']);
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'test-password']);
        $admin->role = 'administrator';
        $admin->save();
        $this->post('/medewerker/slagbomen/uitgang-1/openhouden')->assertForbidden();
        $this->post('/medewerker/login', ['email' => 'staff@example.test', 'password' => 'test-password']);
        $this->post('/medewerker/slagbomen/uitgang-1/openhouden')->assertForbidden();
        $this->post('/medewerker/slagbomen/uitgang-1/vrijgeven')->assertForbidden();
        $this->post('/medewerker/logout');
        $this->post('/medewerker/login', ['email' => 'admin@example.test', 'password' => 'test-password']);
        $this->post('/medewerker/slagbomen/uitgang-99/openhouden')->assertNotFound();
        $this->post('/medewerker/slagbomen/uitgang-1/openhouden')->assertRedirect('/medewerker');
        $this->assertDatabaseHas('gate_holds', ['gate_id' => 'uitgang-1', 'user_id' => $admin->id]);
        $this->get('/medewerker')->assertSee('Wordt opengehouden');
        $this->post('/medewerker/slagbomen/uitgang-1/openen')->assertRedirect('/medewerker');
        $this->assertNull(GateOpening::where('action', 'manual')->firstOrFail()->simulated_closes_at);
        $this->get('/medewerker')->assertSee('openhouden actief bij registratie');
        $this->post('/medewerker/slagbomen/uitgang-1/vrijgeven')->assertRedirect('/medewerker');
        $this->assertDatabaseMissing('gate_holds', ['gate_id' => 'uitgang-1']);
        $this->assertDatabaseHas('gate_openings', ['terminal_id' => 'uitgang-1', 'action' => 'hold', 'user_id' => $admin->id]);
        $this->assertDatabaseHas('gate_openings', ['terminal_id' => 'uitgang-1', 'action' => 'release', 'user_id' => $admin->id]);
    }

    public function test_dashboard_displays_belgian_time_in_winter_and_summer(): void
    {
        $user = User::create(['name' => 'Medewerker', 'email' => 'staff@example.test', 'password' => 'test-password']);
        GateOpening::create(['user_id' => $user->id, 'terminal_id' => 'terminal-1', 'gate_name' => 'Slagboom 1', 'simulated_opened_at' => '2026-12-04 09:00:00', 'simulated_closes_at' => '2026-12-04 09:00:10']);
        GateOpening::create(['user_id' => $user->id, 'terminal_id' => 'terminal-2', 'gate_name' => 'Slagboom 2', 'simulated_opened_at' => '2026-07-04 09:00:00', 'simulated_closes_at' => '2026-07-04 09:00:10']);
        $this->post('/medewerker/login', ['email' => $user->email, 'password' => 'test-password']);
        $this->get('/medewerker')->assertSee('04-12-2026 10:00:00')->assertSee('04-07-2026 11:00:00');
    }

    public function test_only_administrators_can_view_residents(): void
    {
        config(['safegate.hmac_key' => str_repeat('ab', 32)]);
        $this->seed(\Database\Seeders\DemoResidentSeeder::class);
        $staff = User::create(['name' => 'Medewerker', 'email' => 'staff@example.test', 'password' => 'test-password']);
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'test-password']);
        $admin->role = 'administrator';
        $admin->save();
        $this->get('/medewerker/inwoners')->assertForbidden();
        $this->post('/medewerker/login', ['email' => $staff->email, 'password' => 'test-password']);
        $this->get('/medewerker')->assertDontSee('Inwoners bekijken');
        $this->get('/medewerker/inwoners')->assertForbidden();
        $this->post('/medewerker/logout');
        $this->post('/medewerker/login', ['email' => $admin->email, 'password' => 'test-password']);
        $this->get('/medewerker')->assertSee('Inwoners bekijken');
        $this->get('/medewerker/inwoners')->assertOk()->assertHeader('Cache-Control', 'no-store, private')->assertSee('Demo')->assertSee('Inwoner')->assertSee('Voorbeeldstraat')->assertDontSee('99999900192');
        $this->travel(31)->minutes();
        $this->get('/medewerker/inwoners')->assertForbidden();
    }
}
