<?php

/*
 * Contas de acesso criadas pelo UserSeeder. Em ambiente local, conta sem senha definida usa
 * "password"; fora dele, a senha precisa vir do ambiente.
 */
return [
    'super_admin' => [
        'name' => env('SUPER_ADMIN_NAME', 'Dev'),
        'email' => env('SUPER_ADMIN_EMAIL', 'dev@luthianoluthieria.com.br'),
        'password' => env('SUPER_ADMIN_PASSWORD'),
    ],

    'admin' => [
        'name' => env('ADMIN_NAME', 'Luthiano'),
        'email' => env('ADMIN_EMAIL', 'admin@luthianoluthieria.com.br'),
        'password' => env('ADMIN_PASSWORD'),
    ],
];
