<?php

namespace Database\Seeders;

use App\Models\Resident;
use App\Support\IdentifierFingerprint;
use Faker\Factory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Crypt;

class FictionalResidentsSeeder extends Seeder
{
    public function run(): void
    {
        $faker = Factory::create('nl_BE');
        $faker->seed(2026);
        $rows = [];

        // Onmogelijke geboortedata voorkomen dat de nummers echte rijksregisternummers zijn.
        // 99.99.99-001 is de vaste demo en 002 blijft beschikbaar als onbekend nummer.
        $bases = [];
        foreach (range(3, 999) as $sequence) {
            $bases[] = '999999'.sprintf('%03d', $sequence);
        }
        $bases[] = '999998001';
        $bases[] = '999998002';

        foreach ($bases as $base) {
            $identifier = $base.sprintf('%02d', 97 - ((int) $base % 97));
            $rows[] = [
                'first_name' => Crypt::encryptString($faker->firstName()),
                'last_name' => Crypt::encryptString($faker->lastName()),
                'address' => Crypt::encryptString($faker->streetName().' '.$faker->numberBetween(1, 200).', 9999 Fictiegem'),
                'identifier_fingerprint' => IdentifierFingerprint::make($identifier),
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        foreach (array_chunk($rows, 100) as $chunk) {
            // Laat bestaande inwoners en hun gekoppelde bezoeken ongemoeid bij herhaald seeden.
            Resident::insertOrIgnore($chunk);
        }
    }
}
