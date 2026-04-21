<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Ashampoo Translation Studio API
    |--------------------------------------------------------------------------
    |
    | Configuration for the Ashampoo Translation Studio (ATS) API client.
    |
    */

    'base_url' => env('ATS_BASEURL', 'https://translationstudio.ashampoo.com'),

    'token' => env('ATS_TOKEN'),

    'project_id' => env('ATS_PROJECT_ID'),

];
