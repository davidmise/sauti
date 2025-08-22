<?php

require_once __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$columns = \DB::select('SHOW COLUMNS FROM admin_users');
echo "Admin Users table columns:\n";
foreach($columns as $column) {
    echo "- {$column->Field} ({$column->Type}) " . ($column->Null === 'YES' ? 'NULL' : 'NOT NULL') . "\n";
}

echo "\nNews table columns:\n";
$newsColumns = \DB::select('SHOW COLUMNS FROM news');
foreach($newsColumns as $column) {
    echo "- {$column->Field} ({$column->Type}) " . ($column->Null === 'YES' ? 'NULL' : 'NOT NULL') . "\n";
}
