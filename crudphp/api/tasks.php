<?php
require_once 'config.php';

$db = getDatabase();
$method = $_SERVER['REQUEST_METHOD'];

$request_uri = $_SERVER['REQUEST_URI'];

$request_uri = strtok($request_uri, '?');

$path = trim($request_uri, '/');

$id = null;
$isApiRequest = false;

// Проверяем различные форматы путей:
// /tasks
// /tasks/1
// /api/tasks
// /api/tasks/1
// server.php/tasks
// server.php/tasks/1

if (preg_match('#^(api/)?tasks$#', $path, $matches)) {
    $isApiRequest = true;
} elseif (preg_match('#^(api/)?tasks/(\d+)$#', $path, $matches)) {
    $isApiRequest = true;
    $id = (int)$matches[2];
}

if (!$isApiRequest) {
    sendResponse(null, 404, 'Endpoint not found. Available endpoints: GET /tasks, GET /tasks/{id}, POST /tasks, PUT /tasks/{id}, DELETE /tasks/{id}');
}

try {
    switch ($method) {
        case 'GET':
            if ($id) {
                
                if ($db instanceof JsonStorage) {
                    $task = $db->getById($id);
                } else {
                    $stmt = $db->prepare("SELECT * FROM tasks WHERE id = ?");
                    $stmt->execute([$id]);
                    $task = $stmt->fetch(PDO::FETCH_ASSOC);
                }
                
                if ($task) {
                    sendResponse($task, 200, 'Task retrieved successfully');
                } else {
                    sendResponse(null, 404, 'Task not found');
                }
            } else {
                
                if ($db instanceof JsonStorage) {
                    $tasks = $db->getAll();
                } else {
                    $stmt = $db->query("SELECT * FROM tasks ORDER BY created_at DESC");
                    $tasks = $stmt->fetchAll(PDO::FETCH_ASSOC);
                }
                sendResponse($tasks, 200, 'Tasks retrieved successfully');
            }
            break;
            
        case 'POST':
            
            $data = getJsonInput();
            
            $errors = validateTask($data);
            if ($errors) {
                sendResponse(['errors' => $errors], 400, 'Validation failed');
            }
            
            $taskData = [
                'title' => $data['title'] ?? '',
                'description' => $data['description'] ?? '',
                'status' => $data['status'] ?? 'pending'
            ];
            
            if ($db instanceof JsonStorage) {
                $task = $db->create($taskData);
            } else {
                $stmt = $db->prepare("INSERT INTO tasks (title, description, status) VALUES (?, ?, ?)");
                $stmt->execute([$taskData['title'], $taskData['description'], $taskData['status']]);
                $taskId = $db->lastInsertId();
                
                $stmt = $db->prepare("SELECT * FROM tasks WHERE id = ?");
                $stmt->execute([$taskId]);
                $task = $stmt->fetch(PDO::FETCH_ASSOC);
            }
            
            sendResponse($task, 201, 'Task created successfully');
            break;
            
        case 'PUT':
            
            if (!$id) {
                sendResponse(null, 400, 'Task ID is required');
            }
            
            $data = getJsonInput();
            
            $errors = validateTask($data, true);
            if ($errors) {
                sendResponse(['errors' => $errors], 400, 'Validation failed');
            }
            
            if ($db instanceof JsonStorage) {
                $task = $db->update($id, $data);
            } else {
                
                $checkStmt = $db->prepare("SELECT id FROM tasks WHERE id = ?");
                $checkStmt->execute([$id]);
                if (!$checkStmt->fetch()) {
                    sendResponse(null, 404, 'Task not found');
                }
                
                
                $fields = [];
                $values = [];
                
                if (isset($data['title'])) {
                    $fields[] = 'title = ?';
                    $values[] = $data['title'];
                }
                
                if (isset($data['description'])) {
                    $fields[] = 'description = ?';
                    $values[] = $data['description'];
                }
                
                if (isset($data['status'])) {
                    $fields[] = 'status = ?';
                    $values[] = $data['status'];
                }
                
                if (empty($fields)) {
                    sendResponse(null, 400, 'No fields to update');
                }
                
                $fields[] = 'updated_at = datetime("now")';
                $values[] = $id;
                
                $sql = "UPDATE tasks SET " . implode(', ', $fields) . " WHERE id = ?";
                $stmt = $db->prepare($sql);
                $stmt->execute($values);
                
                $stmt = $db->prepare("SELECT * FROM tasks WHERE id = ?");
                $stmt->execute([$id]);
                $task = $stmt->fetch(PDO::FETCH_ASSOC);
            }
            
            if ($task) {
                sendResponse($task, 200, 'Task updated successfully');
            } else {
                sendResponse(null, 404, 'Task not found');
            }
            break;
            
        case 'DELETE':
            
            if (!$id) {
                sendResponse(null, 400, 'Task ID is required');
            }
            
            if ($db instanceof JsonStorage) {
                $deleted = $db->delete($id);
            } else {
                $stmt = $db->prepare("DELETE FROM tasks WHERE id = ?");
                $deleted = $stmt->execute([$id]);
            }
            
            if ($deleted) {
                sendResponse(null, 204, 'Task deleted successfully');
            } else {
                sendResponse(null, 404, 'Task not found');
            }
            break;
            
        default:
            sendResponse(null, 405, 'Method not allowed');
    }
} catch (Exception $e) {
    sendResponse(['error' => $e->getMessage()], 500, 'Server error');
}
?>