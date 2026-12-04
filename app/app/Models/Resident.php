<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Resident extends Model
{
    protected $fillable = ['first_name', 'last_name', 'address', 'identifier_fingerprint'];

    protected function casts(): array
    {
        return [
            'first_name' => 'encrypted',
            'last_name' => 'encrypted',
            'address' => 'encrypted',
        ];
    }
}
