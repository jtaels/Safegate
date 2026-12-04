<?php

namespace App\Http\Controllers;

use App\Models\StaffAlert;
use App\Models\Visit;
use App\Models\User;
use App\Models\GateOpening;
use App\Models\GateHold;
use App\Models\Resident;
use Illuminate\Http\Response;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StaffController extends Controller
{
    private function authenticated(Request $request): bool
    {
        if (Auth::check() && (int) $request->session()->get('staff_until', 0) > now()->timestamp) {
            return true;
        }

        Auth::logout();
        $request->session()->forget('staff_until');
        return false;
    }

    public function index(Request $request): View
    {
        if (! $this->authenticated($request)) {
            return view('staff-login');
        }

        return view('staff', [
            'alerts' => StaffAlert::whereNull('resolved_at')->latest()->limit(100)->get(),
            'visits' => Visit::latest()->limit(100)->get(),
            'terminals' => config('safegate.terminals'),
            'gateOpenings' => GateOpening::with('user')->latest('id')->limit(20)->get(),
            'exitGates' => config('safegate.exit_gates'),
            'heldGates' => GateHold::pluck('gate_id')->all(),
        ]);
    }

    public function login(Request $request): RedirectResponse
    {
        $email = $request->input('email');
        $password = $request->input('password');
        if (! is_string($email) || strlen($email) > 255 || ! is_string($password) || strlen($password) > 1024 || ! Auth::attempt(['email' => mb_strtolower(trim($email)), 'password' => $password])) {
            return redirect('/medewerker')->with('error', 'Aanmelden mislukt. Controleer je gegevens.');
        }

        $request->session()->regenerate();
        $request->session()->put('staff_until', now()->addMinutes(30)->timestamp);
        return redirect('/medewerker');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/medewerker');
    }

    public function resolve(Request $request, StaffAlert $alert): RedirectResponse
    {
        abort_unless($this->authenticated($request), 403);
        $alert->update(['resolved_at' => now()]);
        return redirect('/medewerker');
    }

    public function openGate(Request $request, string $terminal): RedirectResponse
    {
        abort_unless($this->authenticated($request), 403);
        $gates = $this->gates();
        abort_unless(isset($gates[$terminal]), 404);

        $gate = $gates[$terminal];
        $openedAt = now();
        GateOpening::create([
            'user_id' => Auth::id(),
            'terminal_id' => $terminal,
            'gate_name' => $gate,
            'direction' => array_key_exists($terminal, config('safegate.exit_gates')) ? 'uitgang' : 'ingang',
            'simulated_opened_at' => $openedAt,
            'simulated_closes_at' => GateHold::whereKey($terminal)->exists() ? null : $openedAt->copy()->addSeconds(10),
        ]);

        return redirect('/medewerker')->with('notice', $gate.' geopend (simulatie). Er is geen fysieke slagboom aangestuurd.');
    }

    private function gates(): array
    {
        return collect(config('safegate.terminals'))->map(fn ($terminal) => $terminal['gate'])->all() + config('safegate.exit_gates');
    }

    public function holdGate(Request $request, string $gate): RedirectResponse
    {
        $this->requireAdministrator($request);
        $gates = $this->gates();
        abort_unless(isset($gates[$gate]), 404);
        if (! GateHold::whereKey($gate)->exists()) {
            \Illuminate\Support\Facades\DB::transaction(function () use ($gate, $gates) {
                GateHold::create(['gate_id' => $gate, 'user_id' => Auth::id()]);
                GateOpening::create(['user_id' => Auth::id(), 'terminal_id' => $gate, 'gate_name' => $gates[$gate], 'action' => 'hold']);
            });
        }
        return redirect('/medewerker')->with('notice', $gates[$gate].' blijft open (simulatie).');
    }

    public function releaseGate(Request $request, string $gate): RedirectResponse
    {
        $this->requireAdministrator($request);
        $gates = $this->gates();
        abort_unless(isset($gates[$gate]), 404);
        \Illuminate\Support\Facades\DB::transaction(function () use ($gate, $gates) {
            if (GateHold::whereKey($gate)->delete()) {
                GateOpening::create(['user_id' => Auth::id(), 'terminal_id' => $gate, 'gate_name' => $gates[$gate], 'action' => 'release']);
            }
        });
        return redirect('/medewerker')->with('notice', $gates[$gate].' staat opnieuw in automatische modus (simulatie).');
    }

    private function requireAdministrator(Request $request): void
    {
        abort_unless($this->authenticated($request) && Auth::user()->role === 'administrator', 403);
    }

    public function createUser(Request $request): View
    {
        $this->requireAdministrator($request);
        return view('staff-user-create');
    }

    public function residents(Request $request): Response
    {
        $this->requireAdministrator($request);
        $residents = Resident::select(['id', 'first_name', 'last_name', 'address'])->orderBy('id')->paginate(25);

        return response()->view('staff-residents', ['residents' => $residents])
            ->header('Cache-Control', 'no-store, private');
    }

    public function storeUser(Request $request): RedirectResponse
    {
        $this->requireAdministrator($request);
        $email = $request->input('email');
        $data = $request->only('name', 'email', 'password', 'password_confirmation', 'role');
        if (is_string($email)) {
            $data['email'] = mb_strtolower(trim($email));
        }
        $validator = Validator::make($data, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:12', 'confirmed', function ($attribute, $value, $fail) {
                if (is_string($value) && strlen($value) > 72) {
                    $fail('Het wachtwoord mag maximaal 72 bytes bevatten.');
                }
            }],
            'role' => ['required', Rule::in(['administrator', 'medewerker'])],
        ]);
        if ($validator->fails()) {
            return redirect('/medewerker/gebruikers/nieuw')->withErrors($validator)->withInput($request->only('name', 'email', 'role'));
        }

        $user = new User($validator->safe()->only(['name', 'email', 'password']));
        $user->role = $data['role'];
        $user->save();
        return redirect('/medewerker')->with('notice', 'Het account is aangemaakt.');
    }
}
