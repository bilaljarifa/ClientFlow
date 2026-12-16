<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Client extends Model
{
    public $timestamps = false;

    protected $fillable = ['display_name', 'contact_email', 'billing_address'];

    public function projects(): HasMany
    {
        return $this->hasMany(Project::class);
    }
}
