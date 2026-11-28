<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Cross-Origin Resource Sharing (CORS) Configuration
    |--------------------------------------------------------------------------
    |
    | El frontend (Vue + Vite, http://localhost:5173 en desarrollo) consume la
    | API (http://localhost:8000). Como la API es pública y sin sesión/cookies,
    | se permite cualquier origen. Ajusta 'allowed_origins' si lo necesitas.
    |
    */

    'paths' => ['api/*'],

    'allowed_methods' => ['*'],

    'allowed_origins' => ['*'],

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    'supports_credentials' => false,

];
