<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserTest extends Model
{
    protected $fillable = [
        'telegram_id',
        'current_question',
        'answers'
    ];

    protected $casts = [
        'answers' => 'array'
    ];
}

