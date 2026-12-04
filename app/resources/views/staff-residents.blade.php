<!doctype html>
<html lang="nl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Inwoners — Safegate</title>
<style>body{font-family:system-ui;background:#f2f5f4;color:#17352b;padding:2rem}main{max-width:65rem;margin:auto;background:white;padding:2rem;border-radius:.75rem}table{width:100%;border-collapse:collapse}th,td{text-align:left;padding:.7rem;border-bottom:1px solid #d5e0da}.scroll{overflow-x:auto}.paging{display:flex;gap:1.5rem;margin-top:1.5rem}</style></head>
<body><main><h1>Fictieve inwoners</h1><p>Alleen administrators kunnen dit overzicht bekijken.</p>
<div class="scroll"><table><thead><tr><th>Inwoner-ID</th><th>Voornaam</th><th>Achternaam</th><th>Adres</th></tr></thead><tbody>
@forelse ($residents as $resident)<tr><td>{{ $resident->id }}</td><td>{{ $resident->first_name }}</td><td>{{ $resident->last_name }}</td><td>{{ $resident->address }}</td></tr>@empty<tr><td colspan="4">Er zijn geen inwoners gevonden.</td></tr>@endforelse
</tbody></table></div>
<nav class="paging" aria-label="Paginering">
@if ($residents->previousPageUrl()) <a href="{{ $residents->previousPageUrl() }}">Vorige</a> @endif
<span>Pagina {{ $residents->currentPage() }} van {{ $residents->lastPage() }}</span>
@if ($residents->nextPageUrl()) <a href="{{ $residents->nextPageUrl() }}">Volgende</a> @endif
</nav><p><a href="/medewerker">Terug naar medewerkerpaneel</a></p></main></body></html>
