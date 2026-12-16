<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Task extends Model
{
    public const STATUSES = ['todo', 'in_progress', 'done'];

    public $timestamps = false;

    protected $fillable = ['title', 'due_date', 'status', 'position'];
}
