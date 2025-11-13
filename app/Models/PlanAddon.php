<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlanAddon extends Model
{
    protected $fillable = [
        'package_id',
        'name',
        'price',
        'description',
    ];
}
