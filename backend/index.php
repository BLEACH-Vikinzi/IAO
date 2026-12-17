<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PATCH, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json; charset=UTF-8");

// Odgovor na preflight OPTIONS zahtev pregledača
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$dataFile = __DIR__ . '/tasks.json';
$nextIdFile = __DIR__ . '/next-task-id.txt';

// Kreiranje inicijalnog fajla ako ne postoji
if (!file_exists($dataFile)) {
    $initialTasks = [
        ['id' => 1, 'title' => 'Kreirati GitHub organizaciju', 'author' => 'Tim', 'done' => true],
        ['id' => 2, 'title' => 'Podesiti Branch Protection za main', 'author' => 'Tim', 'done' => false]
    ];
    file_put_contents($dataFile, json_encode($initialTasks, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    echo file_get_contents($dataFile);
    exit;
}

if ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);

    if (!is_array($input) || !isset($input['title']) || !is_string($input['title']) || trim($input['title']) === '') {
        http_response_code(400);
        echo json_encode(['error' => 'Naslov zadatka je obavezan.']);
        exit;
    }

    if (!isset($input['author']) || !is_string($input['author']) || trim($input['author']) === '') {
        http_response_code(400);
        echo json_encode(['error' => 'Ime autora je obavezno.']);
        exit;
    }

    $tasks = json_decode(file_get_contents($dataFile), true);
    if (!is_array($tasks)) {
        http_response_code(500);
        echo json_encode(['error' => 'Lista zadataka nije ispravna.']);
        exit;
    }

    $nextId = 1;
    foreach ($tasks as $task) {
        if (isset($task['id']) && is_numeric($task['id'])) {
            $nextId = max($nextId, (int) $task['id'] + 1);
        }
    }
    if (file_exists($nextIdFile)) {
        $storedNextId = trim(file_get_contents($nextIdFile));
        if (is_numeric($storedNextId)) {
            $nextId = max($nextId, (int) $storedNextId);
        }
    }

    $newTask = [
        'id' => $nextId,
        'title' => trim($input['title']),
        'author' => trim($input['author']),
        'done' => false
    ];

    if (file_put_contents($nextIdFile, (string) ($nextId + 1), LOCK_EX) === false) {
        http_response_code(500);
        echo json_encode(['error' => 'Nije moguće sačuvati sledeći ID zadatka.']);
        exit;
    }

    $tasks[] = $newTask;
    if (file_put_contents($dataFile, json_encode($tasks, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX) === false) {
        http_response_code(500);
        echo json_encode(['error' => 'Zadatak nije moguće sačuvati.']);
        exit;
    }

    http_response_code(201);
    echo json_encode($newTask, JSON_UNESCAPED_UNICODE);
    exit;
}

if ($method === 'PATCH') {
    $input = json_decode(file_get_contents('php://input'), true);
    if (
        !is_array($input)
        || !isset($input['id'])
        || !array_key_exists('done', $input)
        || !is_bool($input['done'])
    ) {
        http_response_code(400);
        echo json_encode(['error' => 'ID zadatka i status su obavezni.']);
        exit;
    }

    $tasks = json_decode(file_get_contents($dataFile), true);
    if (!is_array($tasks)) {
        http_response_code(500);
        echo json_encode(['error' => 'Lista zadataka nije ispravna.']);
        exit;
    }

    foreach ($tasks as &$task) {
        if (isset($task['id']) && (string) $task['id'] === (string) $input['id']) {
            $task['done'] = $input['done'];
            $updatedTask = $task;
            unset($task);
            if (file_put_contents($dataFile, json_encode($tasks, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX) === false) {
                http_response_code(500);
                echo json_encode(['error' => 'Status zadatka nije moguće sačuvati.']);
                exit;
            }
            echo json_encode($updatedTask, JSON_UNESCAPED_UNICODE);
            exit;
        }
    }
    unset($task);

    http_response_code(404);
    echo json_encode(['error' => 'Zadatak nije pronađen.']);
    exit;
}

if ($method === 'DELETE') {
    $input = json_decode(file_get_contents('php://input'), true);
    if (!is_array($input) || !isset($input['id'])) {
        http_response_code(400);
        echo json_encode(['error' => 'ID zadatka je obavezan.']);
        exit;
    }

    $tasks = json_decode(file_get_contents($dataFile), true);
    if (!is_array($tasks)) {
        http_response_code(500);
        echo json_encode(['error' => 'Lista zadataka nije ispravna.']);
        exit;
    }

    $taskIndex = null;
    foreach ($tasks as $index => $task) {
        if (isset($task['id']) && (string) $task['id'] === (string) $input['id']) {
            $taskIndex = $index;
            break;
        }
    }

    if ($taskIndex === null) {
        http_response_code(404);
        echo json_encode(['error' => 'Zadatak nije pronađen.']);
        exit;
    }

    $deletedId = $tasks[$taskIndex]['id'];
    array_splice($tasks, $taskIndex, 1);
    if (file_put_contents($dataFile, json_encode($tasks, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) === false) {
        http_response_code(500);
        echo json_encode(['error' => 'Zadatak nije moguće obrisati.']);
        exit;
    }

    echo json_encode(['id' => $deletedId, 'deleted' => true], JSON_UNESCAPED_UNICODE);
    exit;
}

http_response_code(405);
echo json_encode(['error' => 'Metoda nije podržana.']);
