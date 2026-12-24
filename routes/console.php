<?php

use App\Models\User;
use Illuminate\Support\Facades\Artisan;

Artisan::command('hicret:admin', function () {
    $email = $this->ask('Yönetici e-postası');
    $password = $this->secret('Parola (en az 14 karakter)');
    validator(compact('email', 'password'), ['email' => 'required|email|unique:users', 'password' => 'required|min:14|max:72'])->validate();
    User::forceCreate(compact('email', 'password') + ['name' => 'Yönetici', 'role' => 'Süper Yönetici']);
});
