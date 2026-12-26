
<?php
// VanniNest database configuration

return [
    // TiDB Cloud connection details
    'host' => getenv('DB_HOST') ?: 'YOUR_TIDB_HOST',
    'port' => (int)(getenv('DB_PORT') ?: 4000),
    'database' => getenv('DB_NAME') ?: 'vanninest',

    // TiDB username must include your cluster prefix
    'user' => getenv('DB_USER') ?: 'YOUR_CLUSTER_PREFIX.root',
    'password' => getenv('DB_PASSWORD') ?: 'YOUR_TIDB_PASSWORD',

    // TLS certificate
    'ssl_ca' => getenv('DB_SSL_CA')
        ?: __DIR__ . '/certs/isrgrootx1.pem',

    // Disable fictional sample listings in production
    'samples' => false,

    // Optional application settings
    'mail_from' => '',
    'public_url' => ''
];
