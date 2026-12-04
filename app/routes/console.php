<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Validator;
use App\Models\User;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('safegate:medewerker-aanmaken {--administrator : Maak een administrator aan}', function () {
    $name = $this->ask('Naam van de medewerker');
    $email = mb_strtolower(trim((string) $this->ask('E-mailadres')));
    $password = $this->secret('Wachtwoord (minimaal 12 tekens)');
    $confirmation = $this->secret('Herhaal het wachtwoord');

    $validator = Validator::make(compact('name', 'email', 'password', 'confirmation'), [
        'name' => ['required', 'string', 'max:255'],
        'email' => ['required', 'email', 'max:255', 'unique:users,email'],
        'password' => ['required', 'string', 'min:12', 'same:confirmation', function ($attribute, $value, $fail) {
            if (is_string($value) && strlen($value) > 72) {
                $fail('Het wachtwoord mag maximaal 72 bytes bevatten.');
            }
        }],
    ]);
    if ($validator->fails()) {
        foreach ($validator->errors()->all() as $error) {
            $this->error($error);
        }
        return 1;
    }

    $user = new User(['name' => $name, 'email' => $email, 'password' => $password]);
    $user->role = $this->option('administrator') ? 'administrator' : 'medewerker';
    $user->save();
    $this->info('Medewerkeraccount aangemaakt.');
    return 0;
})->purpose('Maak lokaal of via beveiligd serverbeheer een medewerkeraccount aan');
