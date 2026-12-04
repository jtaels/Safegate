<?php

namespace Database\Seeders;

use App\Models\Resident;
use App\Support\IdentifierFingerprint;
use Illuminate\Database\Seeder;

class DemoResidentSeeder extends Seeder
{
    public function run(): void
    {
        Resident::updateOrCreate(
            ['identifier_fingerprint' => IdentifierFingerprint::make('99999900192')],
            ['first_name' => 'Demo', 'last_name' => 'Inwoner', 'address' => 'Voorbeeldstraat 1, 9999 Fictiegem'],
        );
    }
}
