<?php

use App\Enums\Role;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Validator;

// First login on a fresh install, where the demo seeder must not run.
Artisan::command('ledger:owner {email} {name}', function (string $email, string $name) {
    $password = $this->secret('Password (at least 12 characters)');

    $validator = Validator::make(compact('email', 'password'), [
        'email' => ['required', 'email', 'unique:users,email'],
        'password' => ['required', 'string', 'min:12'],
    ]);

    if ($validator->fails()) {
        foreach ($validator->errors()->all() as $error) {
            $this->error($error);
        }

        return 1;
    }

    User::create(['name' => $name, 'email' => $email, 'password' => $password, 'role' => Role::Owner]);
    $this->info("Owner account created for {$email}.");

    return 0;
})->purpose('Create the owner account on a new installation');
