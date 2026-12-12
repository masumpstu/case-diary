<?php

namespace App\Models;

use App\Models\Concerns\SharedOrChamber;
use Illuminate\Database\Eloquent\Model;

class Lawyer extends Model
{
    use SharedOrChamber;

    protected $guarded = ['id'];
}
