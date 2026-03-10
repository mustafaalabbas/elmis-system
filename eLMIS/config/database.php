<?php

return [
    'driver'   => 'sqlsrv',
    'host'     => 'localhost',
    'database' => 'ELMIS_DB',
    'username' => 'php_user',
    'password' => 'StrongPass@123',
    'options'  => [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]
];