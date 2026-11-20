<?php
declare(strict_types=1);

return [
    'app_name' => 'Pharma Cloud',
    'api_base_url' => getenv('API_BASE_URL') ?: 'http://localhost:8000/api',
    'session_name' => 'pharma_cloud_session',
    'debug' => filter_var(getenv('APP_DEBUG') ?: 'false', FILTER_VALIDATE_BOOL),
];
