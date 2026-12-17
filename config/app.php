<?php
declare(strict_types=1);

$environment = getenv('APP_ENV') ?: 'production';
$debugRequested = filter_var(getenv('APP_DEBUG') ?: 'false', FILTER_VALIDATE_BOOLEAN);

return [
    'name' => getenv('APP_NAME') ?: 'أصل المتصدر',
    'env' => $environment,
    // Never expose debug details in a production environment, even if APP_DEBUG is misconfigured.
    'debug' => $environment !== 'production' && $debugRequested,
    'url' => rtrim(getenv('APP_URL') ?: '', '/'),
    'timezone' => getenv('APP_TIMEZONE') ?: 'Asia/Aden',
    'whatsapp' => preg_replace('/\\D+/', '', getenv('WHATSAPP_NUMBER') ?: '967733148606'),
];
