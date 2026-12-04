<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GateHold extends Model
{
    protected $primaryKey = 'gate_id';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = ['gate_id', 'user_id'];
}
