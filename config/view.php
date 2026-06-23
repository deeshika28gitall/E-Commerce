<?php

return [

    'paths' => [
        resource_path('views'),
    ],

    // Store compiled Blade files outside OneDrive-synced project folders to avoid
    // Windows rename/lock issues during runtime view compilation.
    'compiled' => env(
        'VIEW_COMPILED_PATH',
        sys_get_temp_dir().DIRECTORY_SEPARATOR.'e-commerce-blade-cache'
    ),

];
