<?php
return [
    'app_name'    => getenv('APP_NAME')     ?: 'Chirp',
    'app_url'     => getenv('APP_URL')      ?: 'http://localhost',
    'app_env'     => getenv('APP_ENV')      ?: 'development',
    'debug'       => filter_var(getenv('APP_DEBUG') ?: 'true', FILTER_VALIDATE_BOOLEAN),
    'timezone'    => getenv('APP_TIMEZONE') ?: 'UTC',
    'jwt_secret'  => getenv('JWT_SECRET')   ?: 'CHANGE_THIS_TO_A_LONG_RANDOM_SECRET_KEY_IN_PRODUCTION',
    'jwt_ttl'     => (int)(getenv('JWT_TTL') ?: 604800),   // 7 days
    'upload_max'  => (int)(getenv('UPLOAD_MAX_MB') ?: 5) * 1024 * 1024,
    'allowed_img' => ['image/jpeg', 'image/png', 'image/gif', 'image/webp'],
];
