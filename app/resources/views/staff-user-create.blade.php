<!doctype html>
<html lang="nl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Gebruiker aanmaken — Safegate</title>
<style>body{font-family:system-ui;background:#f2f5f4;color:#17352b;padding:2rem}main{max-width:36rem;margin:auto;background:white;padding:2rem;border-radius:.75rem}label{display:block;margin-top:1rem}input,select,button{display:block;width:100%;padding:.8rem;margin-top:.4rem;box-sizing:border-box;font:inherit}button{background:#176345;color:white;border:0;margin-top:1.5rem}.errors{background:#fff0ed;padding:1rem}</style></head>
<body><main><h1>Gebruiker aanmaken</h1>
@if ($errors->any()) <div class="errors" role="alert"><p>Controleer de gegevens:</p><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div> @endif
<form method="post" action="/medewerker/gebruikers">@csrf
<label for="name">Naam</label><input id="name" name="name" value="{{ old('name') }}" maxlength="255" required>
<label for="email">E-mailadres</label><input id="email" name="email" type="email" value="{{ old('email') }}" maxlength="255" required>
<label for="role">Rol</label><select id="role" name="role"><option value="medewerker" @selected(old('role') === 'medewerker')>Medewerker</option><option value="administrator" @selected(old('role') === 'administrator')>Administrator</option></select>
<label for="password">Tijdelijk wachtwoord (minimaal 12 tekens)</label><input id="password" name="password" type="password" minlength="12" autocomplete="new-password" required>
<label for="password_confirmation">Herhaal wachtwoord</label><input id="password_confirmation" name="password_confirmation" type="password" minlength="12" autocomplete="new-password" required>
<button type="submit">Account aanmaken</button></form><p><a href="/medewerker">Terug naar medewerkerpaneel</a></p></main></body></html>
