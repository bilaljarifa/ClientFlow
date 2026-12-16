<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Project extends Model
{
    public $timestamps = false;

    protected $fillable = ['name', 'status', 'due_date'];

    public static function ownedByClient(User $owner, string $client, string $project): Builder
    {
        return static::whereKey($project)->where('client_id', $client)
            ->whereIn('client_id', $owner->clients()->select('clients.id'));
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }
}
