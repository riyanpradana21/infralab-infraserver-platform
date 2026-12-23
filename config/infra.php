<?php

return [
    'simulation_mode' => env('INFRA_SIMULATION_MODE', true),
    'real_adapters_enabled' => env('INFRA_REAL_ADAPTERS_ENABLED', false),
    'sim_engine_url' => env('INFRA_SIM_ENGINE_URL', 'http://127.0.0.1:8092'),
    'nas_service_url' => env('INFRA_NAS_SERVICE_URL', 'http://127.0.0.1:8091'),
    'sftp_api_url' => env('INFRA_SFTP_API_URL', 'http://127.0.0.1:8090'),
    'sftp_admin_user' => env('SFTP_ADMIN_USER', 'sftpadmin'),
    'sftp_admin_password' => env('SFTP_ADMIN_PASSWORD', 'InfraSftpAdmin2026!'),
    'lifecycle_dir' => storage_path('app/infra-lifecycle'),
];
