<?php
echo "Initializing Todo API Database...\n\n";

$folders = ['api', 'database', 'data'];
foreach ($folders as $folder) {
    if (!file_exists($folder)) {
        mkdir($folder, 0777, true);
        echo "Created folder: $folder\n";
    }
}

echo "\nChecking SQLite support...\n";
if (extension_loaded('pdo_sqlite')) {
    echo "✓ PDO SQLite is available\n";
    
    try {
        $pdo = new PDO('sqlite:database/database.sqlite');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $pdo->exec("CREATE TABLE IF NOT EXISTS tasks (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            title TEXT NOT NULL,
            description TEXT,
            status TEXT DEFAULT 'pending',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )");

        $sampleTasks = [
            ['Learn PHP', 'Study PHP basics', 'completed'],
            ['Build REST API', 'Create Todo API with SQLite', 'in_progress'],
            ['Write documentation', 'Document API endpoints', 'pending']
        ];
        
        $stmt = $pdo->prepare("INSERT INTO tasks (title, description, status) VALUES (?, ?, ?)");
        foreach ($sampleTasks as $task) {
            $stmt->execute($task);
        }
        
        echo "✓ SQLite database created with sample data\n";
    } catch (Exception $e) {
        echo "✗ SQLite error: " . $e->getMessage() . "\n";
        echo "Will use JSON storage instead\n";
    }
} else {
    echo "✗ PDO SQLite not available\n";
    echo "Will use JSON storage\n";
}

echo "\nProject initialized!\n\n";
echo "To start the server:\n";
echo "php -S localhost:8000 server.php\n\n";
echo "Test endpoints:\n";
echo "curl http://localhost:8000/tasks\n";
echo "curl -X POST http://localhost:8000/tasks -H 'Content-Type: application/json' -d '{\"title\":\"Test\"}'\n";
?>