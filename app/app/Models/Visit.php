<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Visit extends Model
{
    protected $fillable = ['resident_id', 'terminal_id', 'waste_type', 'weight_kg', 'exited_at', 'simulated_entry_weight_kg', 'simulated_exit_weight_kg'];
}
