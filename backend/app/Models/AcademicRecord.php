<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

class AcademicRecord extends Model
{
    protected $connection = 'mongodb';

    protected $guarded = [];

    public $timestamps = false;
}
