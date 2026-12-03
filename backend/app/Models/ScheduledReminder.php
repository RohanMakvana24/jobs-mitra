<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ScheduledReminder extends Model
{
    use HasFactory;

    protected $table = 'scheduled_reminders';

    protected $guarded = ['id'];
}
