<!doctype html>
<html lang="nl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Safegate — toegang</title>
    <style>
        body { font-family: system-ui, sans-serif; background: #f2f5f4; color: #17352b; margin: 0; padding: 2rem; }
        main { max-width: 32rem; margin: 4rem auto; background: white; padding: 2rem; border-radius: .75rem; }
        label, input, button, select { display: block; width: 100%; box-sizing: border-box; }
        input, button, select { font: inherit; padding: .8rem; margin-top: .6rem; }
        button { background: #176345; color: white; border: 0; border-radius: .3rem; cursor: pointer; }
        .result { padding: 1rem; background: #e7f2eb; margin-top: 1rem; }
    </style>
</head>
<body>
<main>
    <h1>Safegate</h1>
    <p>Demo: steek je kaart in de lezer. In deze simulatie voer je het fictieve nummer handmatig in.</p>
    @if (session('notice'))
        <p class="result" role="status">{{ session('notice') }}</p>
    @endif
    <form method="post" action="/register" autocomplete="off">
        @csrf
        <label for="terminal_id">Terminal (demo: kies een locatie)</label>
        <select id="terminal_id" name="terminal_id">
            @foreach ($terminals as $id => $terminal)
                <option value="{{ $id }}" @selected($terminalId === $id)>{{ $terminal['name'] }} — {{ $terminal['gate'] }}</option>
            @endforeach
        </select>
        <label for="identifier">Fictief identificatienummer</label>
        <input id="identifier" name="identifier" inputmode="text" placeholder="99.99.99-001.92" maxlength="15" required>
        <button type="submit">Controleer toegang</button>
    </form>
    @if (isset($error))
        <p class="result" role="alert">{{ $error }}</p>
    @elseif (isset($allowed))
        <p class="result" role="status">Geen toegang. Vraag een medewerker om hulp.</p>
    @endif
    @if (isset($alertSent)) <p class="result" role="status">Er staat een melding klaar in het medewerkerpaneel. Dit is geen automatische oproep.</p> @endif
    <p><a href="/uitgang">Naar gesimuleerde uitgang</a></p>
</main>
</body>
</html>
