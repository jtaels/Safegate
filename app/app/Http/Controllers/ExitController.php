<?php

namespace App\Http\Controllers;

use App\Models\GateOpening;
use App\Models\GateHold;
use App\Models\Resident;
use App\Models\Visit;
use App\Support\IdentifierFingerprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ExitController extends Controller
{
    public function index(): View
    {
        return view('exit', ['gates' => config('safegate.exit_gates')]);
    }

    public function exit(Request $request): View
    {
        $gates = config('safegate.exit_gates');
        $validator = Validator::make($request->only('identifier', 'gate_id'), [
            'identifier' => ['required', 'string', 'regex:/\A(?:[0-9]{11}|[0-9]{2}\.[0-9]{2}\.[0-9]{2}-[0-9]{3}\.[0-9]{2})\z/'],
            'gate_id' => ['required', 'string', Rule::in(array_keys($gates))],
        ]);
        if ($validator->fails()) {
            return view('exit', ['gates' => $gates, 'message' => 'Ongeldige invoer. Vraag een medewerker om hulp.']);
        }

        $data = $validator->validated();
        $fingerprint = IdentifierFingerprint::make(str_replace(['.', '-'], '', $data['identifier']));
        $resident = Resident::where('identifier_fingerprint', $fingerprint)->first();
        $success = $resident && DB::transaction(function () use ($resident, $data, $gates) {
            $visit = Visit::where('resident_id', $resident->id)->whereNull('exited_at')->orderByDesc('id')->lockForUpdate()->first();
            if (! $visit) {
                return false;
            }
            $openedAt = now();
            $exitWeight = $visit->simulated_entry_weight_kg === null ? null : 1500;
            if (Visit::whereKey($visit->id)->whereNull('exited_at')->update(['exited_at' => $openedAt, 'simulated_exit_weight_kg' => $exitWeight]) !== 1) {
                return false;
            }
            GateOpening::create(['visit_id' => $visit->id, 'terminal_id' => $data['gate_id'], 'gate_name' => $gates[$data['gate_id']], 'direction' => 'uitgang', 'action' => 'visit', 'simulated_opened_at' => $openedAt, 'simulated_closes_at' => GateHold::whereKey($data['gate_id'])->exists() ? null : $openedAt->copy()->addSeconds(10)]);
            return true;
        });

        return view('exit', ['gates' => $gates, 'message' => $success ? $gates[$data['gate_id']].' wordt geopend (simulatie). Je mag het park verlaten.' : 'Geen open bezoek gevonden. Vraag een medewerker om hulp.']);
    }
}
