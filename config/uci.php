<?php

return [
    'user' => env('UCI_USER'),
    'terminal' => env('UCI_TERMINAL'),
    'persona' => env('UCI_PERSONA'),
    'client_name' => trim((string) env('UCI_CLIENT_NAME')),
    'profiles' => env('UCI_PROFILES'),
];
