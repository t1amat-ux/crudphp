<?php
echo "PHP Version: " . phpversion() . "\n\n";

echo "Loaded extensions:\n";
$extensions = get_loaded_extensions();
foreach ($extensions as $ext) {
    echo "- $ext\n";
}

echo "\nChecking for SQLite:\n";
if (extension_loaded('pdo_sqlite')) {
    echo "✓ PDO_SQLITE is loaded\n";
} else {
    echo "✗ PDO_SQLITE is NOT loaded\n";
}

if (extension_loaded('sqlite3')) {
    echo "✓ SQLITE3 is loaded\n";
} else {
    echo "✗ SQLITE3 is NOT loaded\n";
}

echo "\nTesting PDO SQLite connection:\n";
try {
    $pdo = new PDO('sqlite:test.db');
    echo "✓ PDO SQLite connection successful\n";
    unlink('test.db');
} catch (Exception $e) {
    echo "✗ PDO SQLite error: " . $e->getMessage() . "\n";
}
?>