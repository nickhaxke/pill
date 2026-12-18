<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Demo Login
    |--------------------------------------------------------------------------
    | Quick role access is only ever exposed in the local environment and only
    | when explicitly enabled. Production always renders the standard login.
    */
    'demo_login_enabled' => filter_var(env('SHMS_DEMO_LOGIN', env('APP_ENV', 'production') === 'local'), FILTER_VALIDATE_BOOL),
];
