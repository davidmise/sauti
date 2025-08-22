<?php

require_once __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

echo "=== CREATING PERSONAL ACCESS TOKENS TABLE ===\n\n";

try {
    // Create the personal_access_tokens table directly
    $sql = "
    CREATE TABLE IF NOT EXISTS `personal_access_tokens` (
        `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        `tokenable_type` varchar(255) NOT NULL,
        `tokenable_id` bigint(20) unsigned NOT NULL,
        `name` varchar(255) NOT NULL,
        `token` varchar(64) NOT NULL,
        `abilities` text DEFAULT NULL,
        `last_used_at` timestamp NULL DEFAULT NULL,
        `expires_at` timestamp NULL DEFAULT NULL,
        `created_at` timestamp NULL DEFAULT NULL,
        `updated_at` timestamp NULL DEFAULT NULL,
        PRIMARY KEY (`id`),
        UNIQUE KEY `personal_access_tokens_token_unique` (`token`),
        KEY `personal_access_tokens_tokenable_type_tokenable_id_index` (`tokenable_type`,`tokenable_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";

    \DB::statement($sql);
    echo "✅ personal_access_tokens table created successfully!\n\n";

    // Also add it to the migrations table so Laravel knows it's been run
    \DB::table('migrations')->insert([
        'migration' => '2025_08_22_140430_create_personal_access_tokens_table',
        'batch' => 2
    ]);
    echo "✅ Migration record added to migrations table\n\n";

    // Test that the table exists
    $result = \DB::select("SHOW TABLES LIKE 'personal_access_tokens'");
    if (count($result) > 0) {
        echo "✅ Table verification: personal_access_tokens table exists!\n";
    } else {
        echo "❌ Table verification: personal_access_tokens table NOT found!\n";
    }

    echo "\n🎉 SANCTUM TABLE READY! 🎉\n";
    echo "You can now login and Sanctum will work properly.\n\n";

} catch (Exception $e) {
    echo "❌ ERROR: " . $e->getMessage() . "\n";
    echo "Stack trace:\n" . $e->getTraceAsString() . "\n";
}

echo "=== COMPLETE ===\n";
?>
