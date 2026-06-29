<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Connection & table
    |--------------------------------------------------------------------------
    |
    | Where the saga journal lives. Leave the connection null to use the default.
    |
    */

    'connection' => env('SAGA_CONNECTION'),

    'table' => 'sagas',

    /*
    |--------------------------------------------------------------------------
    | Journal
    |--------------------------------------------------------------------------
    |
    | When true, every saga run is recorded to the database — an audit trail and,
    | above all, a way to find runs whose compensation failed. Set to false to
    | run without persistence.
    |
    */

    'journal' => env('SAGA_JOURNAL', true),

];
