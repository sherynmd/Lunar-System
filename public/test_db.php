<?php
require __DIR__ . '/../database/db.php';

$tables = $pdo->query('SHOW TABLES')->fetchAll();
echo 'Connected! Tables found: ' . count($tables);