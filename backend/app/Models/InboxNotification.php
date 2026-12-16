<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InboxNotification extends Model
{
    protected $table = 'notifications';

    public $timestamps = false;

    protected $fillable = ['recipient_id', 'type', 'payload'];

    protected $casts = ['payload' => 'array'];
}
