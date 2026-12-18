<?php
// Copy this file to app.php (same folder), then fill in your own values.
// Never share app.php or upload it to GitHub.

return [
    // Address of the "public" folder, without a slash at the end
    'app_url' => 'http://localhost/Lunar/public',

    // PayMongo secret key. Start with a TEST key (sk_test_...).
    // Leave empty to keep "staff confirms payment".
    'paymongo_secret_key' => '',
    'paymongo_api' => 'https://api.paymongo.com',
    'paymongo_methods' => [
        'gcash' => 'gcash',
        'maya' => 'paymaya',
        'card' => 'card'
    ],

    // Gmail: use an "app password", not your normal password.

    'mail' => [
        'host' => 'smtp.gmail.com',
        'port' => 587,
        'encryption' => 'tls',
        'username' => 'lunar.artrestobar@gmail.com',
        'password' => 'vvbj ftbk bzzq pree',
        'from_name' => 'Lunar: Resto, Café and Bar'
    ]
];
