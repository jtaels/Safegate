<?php

namespace App\Http\Controllers;

use App\Models\Resident;
use App\Models\Visit;
use App\Models\GateOpening;
use App\Models\GateHold;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class VisitController extends Controller
{
    private const WASTE_TYPES = ['papier' => 'Papier en karton', 'glas' => 'Glas', 'hout' => 'Hout', 'groenafval' => 'Groenafval', 'overig' => 'Ander afval'];

    private function resident(Request $request): ?Resident
    {
        $access = $request->session()->get('visit_access');
        if (! is_array($access) || ! isset($access['resident_id'], $access['terminal_id'], $access['expires_at']) || ! isset(config('safegate.terminals')[$access['terminal_id']]) || $access['expires_at'] <= now()->timestamp) {
            $request->session()->forget('visit_access');
            return null;
        }

        return Resident::find($access['resident_id']);
    }

    public function show(Request $request): View|RedirectResponse
    {
        if (! $this->resident($request)) {
            return redirect('/')->with('notice', 'Meld je eerst opnieuw aan.');
        }

        return view('visit', ['wasteTypes' => self::WASTE_TYPES, 'terminal' => config('safegate.terminals')[$request->session()->get('visit_access.terminal_id')]]);
    }

    public function store(Request $request): View|RedirectResponse
    {
        $resident = $this->resident($request);
        if (! $resident) {
            return redirect('/')->with('notice', 'Meld je eerst opnieuw aan.');
        }

        $validator = Validator::make($request->only('waste_type', 'weight_kg'), [
            'waste_type' => ['required', Rule::in(array_keys(self::WASTE_TYPES))],
            'weight_kg' => ['required', 'numeric', 'min:0.1', 'max:10000', 'decimal:0,1'],
        ]);

        if ($validator->fails()) {
            return view('visit', ['wasteTypes' => self::WASTE_TYPES, 'terminal' => config('safegate.terminals')[$request->session()->get('visit_access.terminal_id')], 'error' => 'Kies een afvalsoort en vul een gewicht in tussen 0,1 en 10.000 kg (maximaal één decimaal).']);
        }

        $terminalId = $request->session()->get('visit_access.terminal_id');
        $terminal = config('safegate.terminals')[$terminalId];
        DB::transaction(function () use ($resident, $terminalId, $terminal, $validator) {
            // De demo gaat uit van een voertuig van 1.500 kg plus het ingevoerde afval.
            $visit = Visit::create(['resident_id' => $resident->id, 'terminal_id' => $terminalId, ...$validator->validated(), 'simulated_entry_weight_kg' => 1500 + (float) $validator->validated()['weight_kg']]);
            $openedAt = now();
            GateOpening::create([
                'visit_id' => $visit->id,
                'terminal_id' => $terminalId,
                'gate_name' => $terminal['gate'],
                'action' => 'visit',
                'simulated_opened_at' => $openedAt,
                'simulated_closes_at' => GateHold::whereKey($terminalId)->exists() ? null : $openedAt->copy()->addSeconds(10),
            ]);
        });
        $request->session()->forget('visit_access');
        $request->session()->regenerate();

        return redirect('/?terminal='.$terminalId)->with('notice', 'Je bezoek is geregistreerd. '.$terminal['gate'].' wordt geopend (simulatie). Je mag doorrijden!');
    }

    public function cancel(Request $request): RedirectResponse
    {
        $request->session()->forget('visit_access');
        $request->session()->regenerate();

        return redirect('/');
    }
}
