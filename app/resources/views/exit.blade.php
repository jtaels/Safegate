<!doctype html>
<html lang="nl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Safegate — uitgang</title>
<style>body{font-family:system-ui;background:#f2f5f4;color:#17352b;padding:2rem}main{max-width:32rem;margin:4rem auto;background:white;padding:2rem;border-radius:.75rem}label,input,select,button{display:block;width:100%;box-sizing:border-box}input,select,button{font:inherit;padding:.8rem;margin:.6rem 0 1rem}button{background:#176345;color:white;border:0;border-radius:.3rem}.result{padding:1rem;background:#e7f2eb}</style></head>
<body><main><h1>Uitgang</h1><p>Demo: simuleer het opnieuw uitlezen van je kaart om je bezoek af te sluiten. De uitgaande weging is fictief en gaat uit van een voertuig van 1.500 kg nadat het afval is gelost.</p>
@if(isset($message)) <p class="result" role="status">{{ $message }}</p> @endif
<form method="post" action="/uitgang" autocomplete="off">@csrf
<label for="gate_id">Uitgang</label><select name="gate_id" id="gate_id">@foreach($gates as $id => $gate)<option value="{{ $id }}">{{ $gate }}</option>@endforeach</select>
<label for="identifier">Fictief identificatienummer</label><input id="identifier" name="identifier" placeholder="99.99.99-001.92" maxlength="15" required>
<button type="submit">Sluit bezoek af</button></form><p><a href="/">Terug naar ingang</a></p></main></body></html>
