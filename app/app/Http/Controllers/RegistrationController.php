<?php

namespace App\Http\Controllers;

use App\Models\Resident;
use App\Models\StaffAlert;
use App\Support\IdentifierFingerprint;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RegistrationController extends Controller
{
    public function index(Request $request): View
    {
        $terminals = config('safegate.terminals');
        $terminalId = $request->query('terminal', 'terminal-1');

        return view('register', ['terminals' => $terminals, 'terminalId' => is_string($terminalId) && isset($terminals[$terminalId]) ? $terminalId : 'terminal-1']);
    }

    public function register(Request $request): View|RedirectResponse
    {
        $request->session()->forget('visit_access');
        $terminals = config('safegate.terminals');
        $terminalValidator = Validator::make($request->only('terminal_id'), [
            'terminal_id' => ['required', 'string', Rule::in(array_keys($terminals))],
        ]);
        if ($terminalValidator->fails()) {
            return redirect('/')->with('notice', 'Kies een geldige terminal.');
        }
        $terminalId = $terminalValidator->validated()['terminal_id'];
        $validator = Validator::make($request->only('identifier'), [
            'identifier' => ['required', 'string', 'regex:/\A(?:[0-9]{11}|[0-9]{2}\.[0-9]{2}\.[0-9]{2}-[0-9]{3}\.[0-9]{2})\z/'],
        ]);

        if ($validator->fails()) {
            StaffAlert::create(['reason' => 'Ongeldige invoer aan de terminal', 'terminal_id' => $terminalId]);
            return view('register', ['terminals' => $terminals, 'terminalId' => $terminalId, 'error' => 'Het nummer heeft een ongeldig formaat. Vraag een medewerker om hulp.', 'alertSent' => true]);
        }

        $fingerprint = IdentifierFingerprint::make(str_replace(['.', '-'], '', $request->input('identifier')));
        $resident = Resident::where('identifier_fingerprint', $fingerprint)->first();

        if (! $resident) {
            StaffAlert::create(['reason' => 'Onbekend nummer aan de terminal', 'terminal_id' => $terminalId]);
            return view('register', ['terminals' => $terminals, 'terminalId' => $terminalId, 'allowed' => false, 'alertSent' => true]);
        }

        $request->session()->regenerate();
        $request->session()->put('visit_access', ['resident_id' => $resident->id, 'terminal_id' => $terminalId, 'expires_at' => now()->addMinutes(5)->timestamp]);

        return redirect('/visit');
    }
}
