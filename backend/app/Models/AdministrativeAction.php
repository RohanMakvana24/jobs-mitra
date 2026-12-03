<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AdministrativeAction extends Model
{
    use HasFactory;

    protected $table = 'administrative_actions';

    protected $guarded = ['id'];
}
