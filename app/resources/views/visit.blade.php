<!doctype html>
<html lang="nl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Safegate — afval registreren</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: system-ui, sans-serif; background: #f2f5f4; color: #17352b; margin: 0; padding: 1.5rem; }
        main { max-width: 46rem; margin: 2rem auto; background: white; padding: 2rem; border-radius: .75rem; }
        fieldset { border: 0; padding: 0; margin: 1.5rem 0; }
        legend, .weight-label { font-weight: 700; margin-bottom: .75rem; }
        .choices { display: grid; grid-template-columns: repeat(auto-fit, minmax(10rem, 1fr)); gap: .75rem; }
        .choice { display: flex; align-items: center; gap: .6rem; padding: 1rem; border: 2px solid #a6bcb1; border-radius: .5rem; min-height: 4.5rem; cursor: pointer; }
        .choice:has(input:checked) { border-color: #176345; background: #e7f2eb; }
        input[type=radio] { width: 1.3rem; height: 1.3rem; }
        input[type=number] { display: block; font: inherit; width: 100%; padding: 1rem; margin: .5rem 0 1.5rem; }
        button { font: inherit; padding: 1rem; min-height: 3.5rem; border-radius: .4rem; cursor: pointer; }
        .primary { width: 100%; border: 0; background: #176345; color: white; font-weight: 700; }
        .cancel { background: white; color: #17352b; border: 1px solid #a6bcb1; margin-top: .75rem; }
        .error { background: #fff0ed; padding: 1rem; }
    </style>
</head>
<body>
<main>
    <h1>Toegang toegestaan</h1>
    <p>{{ $terminal['name'] }} — {{ $terminal['gate'] }}</p>
    <p>Registreer eerst je afval. Daarna wordt de slagboom in deze demo geopend.</p>
    <p>Kies één afvalsoort en vul het geschatte gewicht in. Er wordt geen betaling uitgevoerd.</p>
    <p>De weegbrug wordt gesimuleerd: de demo rekent met een voertuig van 1.500 kg en telt het opgegeven afvalgewicht erbij op.</p>
    @if (isset($error)) <p class="error" role="alert">{{ $error }}</p> @endif
    <form method="post" action="/visit">
        @csrf
        <fieldset>
            <legend>Welke soort afval breng je?</legend>
            <div class="choices">
                @foreach ($wasteTypes as $value => $label)
                    <label class="choice"><input type="radio" name="waste_type" value="{{ $value }}" required> {{ $label }}</label>
                @endforeach
            </div>
        </fieldset>
        <label class="weight-label" for="weight_kg">Geschat gewicht in kilogram</label>
        <input id="weight_kg" name="weight_kg" type="number" inputmode="decimal" min="0.1" max="10000" step="0.1" required>
        <button class="primary" type="submit">Registreer bezoek</button>
    </form>
    <form method="post" action="/visit/cancel">@csrf <button class="cancel" type="submit">Annuleren</button></form>
</main>
</body>
</html>
