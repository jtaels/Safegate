<!doctype html>
<html lang="nl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Safegate — medewerker</title>
<style>body{font-family:system-ui;background:#f2f5f4;color:#17352b;padding:2rem}main{max-width:30rem;margin:auto;background:white;padding:2rem;border-radius:.75rem}input,button{display:block;width:100%;padding:.8rem;margin-top:.7rem;box-sizing:border-box;font:inherit}button{background:#176345;color:white;border:0}</style></head>
<body><main><h1>Medewerker aanmelden</h1>
@if (session('error')) <p role="alert">{{ session('error') }}</p> @endif
<form method="post" action="/medewerker/login">@csrf<label for="email">E-mailadres</label><input id="email" name="email" type="email" required autocomplete="username"><label for="password">Wachtwoord</label><input id="password" name="password" type="password" required autocomplete="current-password"><button>Aanmelden</button></form>
<p><a href="/">Terug naar terminal</a></p></main></body></html>
