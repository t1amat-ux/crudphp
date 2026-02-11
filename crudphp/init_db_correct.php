<?php
echo "Creating correct SQLite database...\n\n";

$dbFile = 'database/database.sqlite';

if (file_exists($dbFile)) {
    unlink($dbFile);
    echo "Removed corrupted database file\n";
}

if (!file_exists('database')) {
    mkdir('database', 0777, true);
    echo "Created database folder\n";
}

try {
    $pdo = new PDO('sqlite:' . $dbFile);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "✓ SQLite connection established\n";
    
    $sql = "CREATE TABLE IF NOT EXISTS tasks (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        title TEXT NOT NULL,
        description TEXT,
        status TEXT DEFAULT 'pending',
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )";
    
    $pdo->exec($sql);
    echo "✓ Table 'tasks' created\n";
    
    $sampleTasks = [
        ['Learn PHP', 'Study PHP basics', 'completed'],
        ['Build REST API', 'Create Todo API with SQLite', 'in_progress'],
        ['Write documentation', 'Document API endpoints', 'pending']
    ];
    
    $stmt = $pdo->prepare("INSERT INTO tasks (title, description, status) VALUES (?, ?, ?)");
    
    foreach ($sampleTasks as $task) {
        $stmt->execute($task);
    }
    
    echo "✓ " . count($sampleTasks) . " sample tasks inserted\n\n";
    
    echo "Contents of database:\n";
    echo "====================\n";
    
    $result = $pdo->query("SELECT * FROM tasks");
    $tasks = $result->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($tasks as $task) {
        echo "ID: {$task['id']}\n";
        echo "Title: {$task['title']}\n";
        echo "Description: {$task['description']}\n";
        echo "Status: {$task['status']}\n";
        echo "Created: {$task['created_at']}\n";
        echo "Updated: {$task['updated_at']}\n";
        echo str_repeat("-", 40) . "\n";
    }
    
    $size = filesize($dbFile);
    echo "\nDatabase file size: " . $size . " bytes\n";
    
    $header = file_get_contents($dbFile, false, null, 0, 16);
    echo "SQLite file header: " . bin2hex($header) . "\n";
    
    if (strpos($header, 'SQLite format 3') === 0) {
        echo "Valid SQLite database file\n";
    } else {
        echo " File header doesn't look like SQLite\n";
    }
    
} catch (PDOException $e) {
    echo "✗ Error: " . $e->getMessage() . "\n\n";
    
    echo "Creating SQL dump file instead...\n";
    
    $sqlDump = "CREATE TABLE tasks (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    title TEXT NOT NULL,
    description TEXT,
    status TEXT DEFAULT 'pending',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO tasks (title, description, status) VALUES 
('Learn PHP', 'Study PHP basics', 'completed'),
('Build REST API', 'Create Todo API with SQLite', 'in_progress'),
('Write documentation', 'Document API endpoints', 'pending');";
    
    file_put_contents('database/schema.sql', $sqlDump);
    echo "✓ SQL dump saved to: database/schema.sql\n";
}
?>