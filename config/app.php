<?php
// Application configuration
return [
    'name' => 'APSDreamHome',
    'version' => '1.0.0',
    'env' => getenv('APP_ENV') ?: 'development',
    'debug' => filter_var(getenv('APP_DEBUG') ?: 'true', FILTER_VALIDATE_BOOLEAN),
    'url' => getenv('APP_URL') ?: 'http://localhost/apsdreamhome',
    'timezone' => 'Asia/Kolkata',
    'locale' => 'en',
];?>