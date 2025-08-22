<?php

return [
    /*
    |--------------------------------------------------------------------------
    | List your email providers
    |--------------------------------------------------------------------------
    |
    | Enjoy a life with multimail
    |
    */
    'use_default_mail_facade_in_tests' => true,

    'emails'  => [
        'wiser.contatosite@activox.com.br' => [
            'pass'          => 'Wiser@2020',
            'username'      => 'wiser.contatosite@activox.com.br',
            'from_name'     => 'Wiser Tecnologia',
            // 'reply_to_mail' => 'reply@example.com',
        ],
        // 'contact@example.net'  => [
        //     'pass'     => env('second_mail_password'),
        // ],
    ],

    'provider' => [
        'default' => [
            'host'      => 'smtp.activox.com.br',
            'port'      => '587',
            'encryption' => '',
        ],
    ],

];
