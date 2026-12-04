<?php

return [
    'hmac_key' => env('SAFEGATE_HMAC_KEY'),
    'terminals' => [
        'terminal-1' => ['name' => 'Terminal 1', 'gate' => 'Slagboom 1'],
        'terminal-2' => ['name' => 'Terminal 2', 'gate' => 'Slagboom 2'],
    ],
    'exit_gates' => [
        'uitgang-1' => 'Uitgang 1',
    ],
];
