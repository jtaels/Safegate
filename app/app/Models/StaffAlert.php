<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StaffAlert extends Model
{
    protected $fillable = ['reason', 'resolved_at', 'terminal_id'];
}
