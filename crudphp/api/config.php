<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

// Подключение к SQLite
function getDatabase() {
    $dbFile = __DIR__ . '/../database/database.sqlite';
    
    if (!file_exists(dirname($dbFile))) {
        mkdir(dirname($dbFile), 0777, true);
    }
    
    try {
        $pdo = new PDO('sqlite:' . $dbFile);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        $pdo->exec("CREATE TABLE IF NOT EXISTS tasks (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            title TEXT NOT NULL,
            description TEXT,
            status TEXT DEFAULT 'pending',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )");
        
        return $pdo;
    } catch (PDOException $e) {
        return new JsonStorage();
    }
}

// Fallback хранилище на JSON
class JsonStorage {
    private $file = __DIR__ . '/../data/tasks.json';
    
    public function __construct() {
        if (!file_exists(dirname($this->file))) {
            mkdir(dirname($this->file), 0777, true);
        }
        
        if (!file_exists($this->file)) {
            file_put_contents($this->file, '[]');
        }
    }

    public function prepare($sql) {
        return new JsonStatement($this, $sql);
    }
    
    public function query($sql) {
        return new JsonStatement($this, $sql);
    }
    
    public function lastInsertId() {
        $data = json_decode(file_get_contents($this->file), true);
        return empty($data) ? 1 : max(array_column($data, 'id')) + 1;
    }
    
    public function exec($sql) {

        return true;
    }
    
    public function getAll() {
        $data = file_get_contents($this->file);
        return json_decode($data, true) ?: [];
    }
    
    public function getById($id) {
        $tasks = $this->getAll();
        foreach ($tasks as $task) {
            if ($task['id'] == $id) return $task;
        }
        return null;
    }
    
    public function create($task) {
        $tasks = $this->getAll();
        $task['id'] = empty($tasks) ? 1 : max(array_column($tasks, 'id')) + 1;
        $task['created_at'] = date('Y-m-d H:i:s');
        $task['updated_at'] = date('Y-m-d H:i:s');
        $tasks[] = $task;
        file_put_contents($this->file, json_encode($tasks, JSON_PRETTY_PRINT));
        return $task;
    }
    
    public function update($id, $data) {
        $tasks = $this->getAll();
        foreach ($tasks as &$task) {
            if ($task['id'] == $id) {
                $task = array_merge($task, $data);
                $task['updated_at'] = date('Y-m-d H:i:s');
                file_put_contents($this->file, json_encode($tasks, JSON_PRETTY_PRINT));
                return $task;
            }
        }
        return null;
    }
    
    public function delete($id) {
        $tasks = $this->getAll();
        $newTasks = [];
        $deleted = false;
        
        foreach ($tasks as $task) {
            if ($task['id'] != $id) {
                $newTasks[] = $task;
            } else {
                $deleted = true;
            }
        }
        
        if ($deleted) {
            file_put_contents($this->file, json_encode($newTasks, JSON_PRETTY_PRINT));
            return true;
        }
        
        return false;
    }
}

class JsonStatement {
    private $storage;
    private $sql;
    
    public function __construct($storage, $sql) {
        $this->storage = $storage;
        $this->sql = $sql;
    }
    
    public function execute($params = []) {
        return true;
    }
    
    public function fetch($mode = PDO::FETCH_ASSOC) {
        if (preg_match('/WHERE id = \?/', $this->sql)) {
            return null;
        }
        return null;
    }
    
    public function fetchAll($mode = PDO::FETCH_ASSOC) {
        if (strpos($this->sql, 'SELECT') !== false) {
            return $this->storage->getAll();
        }
        return [];
    }
}

function sendResponse($data = null, $status = 200, $message = '') {
    http_response_code($status);
    
    $response = [
        'success' => $status >= 200 && $status < 300,
        'message' => $message,
        'timestamp' => date('Y-m-d H:i:s')
    ];
    
    if ($data !== null) {
        $response['data'] = $data;
    }
    
    echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    exit;
}

function validateTask($data, $isUpdate = false) {
    $errors = [];
    
    if (!$isUpdate || isset($data['title'])) {
        if (empty(trim($data['title'] ?? ''))) {
            $errors[] = 'Title is required';
        }
    }
    
    if (isset($data['status'])) {
        $allowedStatuses = ['pending', 'in_progress', 'completed'];
        if (!in_array($data['status'], $allowedStatuses)) {
            $errors[] = 'Status must be: pending, in_progress, or completed';
        }
    }
    
    return $errors;
}

function getJsonInput() {
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);
    
    if (json_last_error() !== JSON_ERROR_NONE) {
        sendResponse(['error' => 'Invalid JSON: ' . json_last_error_msg()], 400);
    }
    
    return $data ?? [];
}
?>