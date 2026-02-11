<?php

$request_uri = $_SERVER['REQUEST_URI'];
$request_uri = strtok($request_uri, '?');

if ($request_uri === '/' || $request_uri === '' || $request_uri === '/index.html') {
    header('Content-Type: text/html; charset=utf-8');
    
    if (file_exists(__DIR__ . '/index.html')) {
        readfile(__DIR__ . '/index.html');
    } else {
        echo '<h1>Todo API</h1><p>File index.html not found. Create him in project.</p>';
    }
    return true;
}

if (strpos($request_uri, '/tasks') === 0 || strpos($request_uri, 'tasks') === 0) {
    $_SERVER['SCRIPT_NAME'] = '/api/tasks.php';
    require __DIR__ . '/api/tasks.php';
    return true;
}

if (php_sapi_name() === 'cli-server') {
    $file = __DIR__ . $request_uri;
    if (is_file($file)) {
        return false;
    }
}

// 404
header('Content-Type: application/json');
http_response_code(404);
echo json_encode(['error' => 'Endpoint not found']);
?>