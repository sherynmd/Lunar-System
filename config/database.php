
<?php

// Current storage: json
// Change to mysql when the database is ready.
define('STORAGE_DRIVER', 'json');

// MySQL settings for future use
define('DB_HOST', 'localhost');
define('DB_NAME', 'lunar_db');
define('DB_USER', 'root');
define('DB_PASS', '');

define('USERS_FILE', dirname(__DIR__) . '/data/users.json');
