<?php

return [

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
        'scheme' => 'https',
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'cloudinary' => [
        'cloud_name'    => env('CLOUDINARY_CLOUD_NAME'),
        'api_key'       => env('CLOUDINARY_API_KEY'),
        'api_secret'    => env('CLOUDINARY_API_SECRET'),
        'url'           => env('CLOUDINARY_URL'),
        'upload_folder' => env('CLOUDINARY_UPLOAD_FOLDER', 'task-mgmt'),
        'secure'        => filter_var(env('CLOUDINARY_SECURE', true), FILTER_VALIDATE_BOOLEAN),
    ],

];
