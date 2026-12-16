<?php

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Validator;

Artisan::command('clientflow:freelancer {email}', function () {
    $input = [
        'email' => $this->argument('email'),
        'name' => $this->ask('Name'),
        'password' => $this->secret('Password (12 to 72 bytes)'),
    ];
    $validated = Validator::make($input, [
        'email' => ['required', 'email', 'max:255', 'unique:users,email'],
        'name' => ['required', 'string', 'max:255'],
        'password' => ['required', 'string', 'min:12'],
    ])->validate();

    if (strlen($validated['password']) > 72) {
        $this->error('The password exceeds the bcrypt limit of 72 bytes.');

        return 1;
    }

    $user = new User($validated);
    $user->role = 'freelancer';
    $user->save();
    $this->info('Freelancer account created.');
})->purpose('Create a freelancer account with a password entered locally');
