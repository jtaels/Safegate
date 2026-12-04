<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GateOpening extends Model
{
    protected $fillable = ['user_id', 'visit_id', 'terminal_id', 'gate_name', 'direction', 'action', 'simulated_opened_at', 'simulated_closes_at'];

    protected function casts(): array
    {
        return ['simulated_opened_at' => 'datetime', 'simulated_closes_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
