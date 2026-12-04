<!doctype html>
<html lang="nl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Safegate — medewerkerpaneel</title>
<style>body{font-family:system-ui;background:#f2f5f4;color:#17352b;padding:2rem}main{max-width:65rem;margin:auto;background:white;padding:2rem;border-radius:.75rem}table{width:100%;border-collapse:collapse}th,td{text-align:left;padding:.7rem;border-bottom:1px solid #d5e0da}button{font:inherit;padding:.6rem;cursor:pointer}section{margin-top:2rem} .scroll{overflow-x:auto}</style></head>
<body><main><h1>Medewerkerpaneel</h1><p>Tijdstippen in Belgische tijd (Europe/Brussels).</p><p>Aangemeld als {{ auth()->user()->name }}. Demo-overzicht: vernieuw de pagina voor nieuwe meldingen.</p>
@if (session('notice')) <p role="status">{{ session('notice') }}</p> @endif
@if (auth()->user()->role === 'administrator') <p><a href="/medewerker/gebruikers/nieuw">Gebruiker aanmaken</a> · <a href="/medewerker/inwoners">Inwoners bekijken</a></p> @endif
<form method="post" action="/medewerker/logout">@csrf<button>Afmelden</button></form>
<section><h2>Slagbomen bedienen</h2><p>Dit is een simulatie: er wordt geen fysieke slagboom aangestuurd.</p>
@php($allGates = collect($terminals)->map(fn ($terminal) => $terminal['gate'])->all() + $exitGates)
@foreach ($allGates as $id => $gate)
<div><p><strong>{{ $gate }}</strong> — {{ in_array($id, $heldGates, true) ? 'Wordt opengehouden (simulatie)' : 'Automatische modus (simulatie)' }}</p>
<form method="post" action="/medewerker/slagbomen/{{ $id }}/openen">@csrf<button type="submit">{{ $gate }} openen (simulatie)</button></form>
@if (auth()->user()->role === 'administrator')
    @if (in_array($id, $heldGates, true))
    <form method="post" action="/medewerker/slagbomen/{{ $id }}/vrijgeven">@csrf<button type="submit">Openhouden stoppen</button></form>
    @else
    <form method="post" action="/medewerker/slagbomen/{{ $id }}/openhouden">@csrf<button type="submit">{{ $gate }} openhouden (simulatie)</button></form>
    @endif
@endif
</div>
@endforeach
<h3>Recente slagboomactiviteiten (simulatie)</h3>
@forelse ($gateOpenings as $opening)
    @if ($opening->simulated_opened_at)
        <p>{{ $opening->gate_name }} ({{ $opening->direction }}) — @if($opening->action === 'visit') bezoek #{{ $opening->visit_id ?? 'verwijderd' }} @else handmatig door {{ $opening->user?->name ?? 'Account verwijderd' }} @endif — poort geopend op {{ $opening->simulated_opened_at->copy()->timezone('Europe/Brussels')->format('d-m-Y H:i:s') }} — @if($opening->simulated_closes_at) {{ $opening->simulated_closes_at->isFuture() ? 'sluiting voorzien op' : 'poort gesloten op' }} {{ $opening->simulated_closes_at->copy()->timezone('Europe/Brussels')->format('d-m-Y H:i:s') }} (simulatie) @else openhouden actief bij registratie; geen sluitingstijd berekend @endif.</p>
    @else
        <p>{{ $opening->created_at->copy()->timezone('Europe/Brussels')->format('d-m-Y H:i:s') }} — {{ $opening->gate_name }} — {{ match ($opening->action) { 'hold' => 'openhouden gestart', 'release' => 'automatische modus hersteld', default => 'handmatig geopend' } }} door {{ $opening->user?->name ?? 'Account verwijderd' }} (simulatie).</p>
    @endif
@empty<p>Nog geen slagboomactiviteiten.</p>@endforelse
</section>
<section><h2>Open meldingen</h2>
@forelse ($alerts as $alert)
<article><p>{{ $alert->created_at->copy()->timezone('Europe/Brussels')->format('d-m-Y H:i') }} — {{ $alert->reason }} — {{ $terminals[$alert->terminal_id]['name'] ?? 'Onbekende terminal' }} — {{ $terminals[$alert->terminal_id]['gate'] ?? 'Onbekende slagboom' }} — Bezoeker onbekend</p><form method="post" action="/medewerker/meldingen/{{ $alert->id }}/afhandelen">@csrf<button>Markeer als afgehandeld</button></form></article>
@empty <p>Geen open meldingen.</p> @endforelse
</section><section><h2>Recente registraties</h2><div class="scroll"><table><thead><tr><th>Tijdstip</th><th>Inwoner-ID</th><th>Terminal</th><th>Slagboom</th><th>Afvalsoort</th><th>Afval (geschat)</th><th>Wagen in (fictief)</th><th>Wagen uit (fictief)</th></tr></thead><tbody>
@forelse ($visits as $visit)<tr><td>{{ $visit->created_at->copy()->timezone('Europe/Brussels')->format('d-m-Y H:i') }}</td><td>{{ $visit->resident_id }}</td><td>{{ $terminals[$visit->terminal_id]['name'] ?? 'Onbekend' }}</td><td>{{ $terminals[$visit->terminal_id]['gate'] ?? 'Onbekend' }}</td><td>{{ $visit->waste_type }}</td><td>{{ $visit->weight_kg }} kg</td><td>{{ $visit->simulated_entry_weight_kg !== null ? $visit->simulated_entry_weight_kg.' kg' : 'Niet beschikbaar' }}</td><td>{{ $visit->simulated_exit_weight_kg !== null ? $visit->simulated_exit_weight_kg.' kg' : 'Niet beschikbaar' }}</td></tr>@empty<tr><td colspan="8">Nog geen registraties.</td></tr>@endforelse
</tbody></table></div></section></main></body></html>
