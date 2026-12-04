<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/security/Task1.php';

ini_set('display_errors', '0');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header('Cross-Origin-Resource-Policy: same-origin');

function securityJson(int $status, array $body): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($body, JSON_THROW_ON_ERROR);
    exit;
}

$host = '127.0.0.1:' . ($_SERVER['SERVER_PORT'] ?? '');
if (($_SERVER['REMOTE_ADDR'] ?? '') !== '127.0.0.1' || ($_SERVER['HTTP_HOST'] ?? '') !== $host) {
    securityJson(403, ['error' => 'Security is available only on the local IPv4 address.']);
}
$method = $_SERVER['REQUEST_METHOD'] ?? '';
if ($method === 'POST' && ($_SERVER['HTTP_ORIGIN'] ?? '') !== 'http://' . $host) {
    securityJson(403, ['error' => 'A same-origin request is required.']);
}
if (!in_array($method, ['GET', 'POST'], true)) {
    header('Allow: GET, POST');
    securityJson(405, ['error' => 'Unsupported method.']);
}

session_name('NETSCOPE_SECURITY');
session_start(['use_strict_mode' => true, 'cookie_httponly' => true, 'cookie_samesite' => 'Strict']);
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));
$task = new SecurityTask2();
$certificates = new SecurityTask1($task);
$uploadLimit = ini_parse_quantity((string) ini_get('upload_max_filesize'));
$postLimit = ini_parse_quantity((string) ini_get('post_max_size'));
$maxBytes = min(SecurityTask2::MAX_BYTES, max(0, $uploadLimit),
    $postLimit > 0 ? max(0, $postLimit - 65536) : SecurityTask2::MAX_BYTES);

try {
    $task->cleanupExpired();
    if ($method === 'GET') {
        if (!isset($_GET['job'], $_GET['artifact'])) {
            securityJson(200, ['csrf' => $_SESSION['csrf'], 'maxBytes' => $maxBytes]);
        }
        $id = $_GET['job'];
        $artifact = $_GET['artifact'];
        if (!is_string($id) || !is_string($artifact) || $artifact === 'key'
            || !isset($_SESSION['jobs'][$id]['files'][$artifact])) {
            securityJson(404, ['error' => 'Artifact is unavailable.']);
        }
        $record = $_SESSION['jobs'][$id];
        $name = $record['files'][$artifact]['name'];
        try {
            $lease = $task->lease($record['directory']);
            $path = $task->artifactPath($record['directory'], $name);
        } catch (RuntimeException) {
            securityJson(404, ['error' => 'Artifact is unavailable.']);
        }
        session_write_close();
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . $name . '"');
        header('Content-Length: ' . (string) filesize($path));
        readfile($path);
        exit;
    }

    $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!hash_equals($_SESSION['csrf'], $token)) {
        securityJson(403, ['error' => 'Invalid request token.']);
    }
    $action = $_POST['action'] ?? 'encrypt';
    if ($action === 'certificate-prepare') {
        $student = $_POST['student'] ?? null;
        if (!is_string($student)) {
            securityJson(400, ['error' => 'A student name is required.']);
        }
        $record = $certificates->prepare($student);
        $id = bin2hex(random_bytes(16));
        $_SESSION['certificateJobs'][$id] = $record;
        securityJson(201, ['job' => $id, 'manualCommand' => '"' . $record['launcher'] . '"']);
    }
    if ($action === 'certificate-launch' || $action === 'certificate-status') {
        $id = $_POST['job'] ?? null;
        if (!is_string($id) || !isset($_SESSION['certificateJobs'][$id])) {
            securityJson(404, ['error' => 'Certificate job is unavailable.']);
        }
        $record = $_SESSION['certificateJobs'][$id];
        if ($action === 'certificate-launch') {
            securityJson(200, ['dispatched' => $certificates->openConsole($record)]);
        }
        $result = $certificates->verify($record);
        if ($result['state'] === 'verified') {
            $_SESSION['jobs'][$id] = ['directory' => $record['directory'], 'files' => $result['files']];
            $result['files']['certificate']['download'] = '/security-task2.php?job=' . $id . '&artifact=certificate';
        }
        securityJson(200, $result);
    }
    if ($action !== 'encrypt') {
        securityJson(400, ['error' => 'Unsupported Security action.']);
    }
    $upload = $_FILES['file'] ?? [];
    $student = $_POST['student'] ?? null;
    $name = $upload['name'] ?? null;
    $source = $upload['tmp_name'] ?? null;
    $size = $upload['size'] ?? null;
    if (($upload['error'] ?? null) !== UPLOAD_ERR_OK || !is_string($source)
        || !is_int($size) || $size < 0 || $size > $maxBytes
        || !is_string($student) || !is_string($name) || ($upload['full_path'] ?? $name) !== $name
        || !is_uploaded_file($source)) {
        securityJson(400, ['error' => 'Submit one regular file within the upload limit and a student name.']);
    }
    $task->validateNames($name, $student);
    $directory = $task->createJob();
    $lease = $task->lease($directory);
    if (!copy($source, $directory . DIRECTORY_SEPARATOR . $name)) {
        throw new RuntimeException('Could not store the upload.');
    }
    $result = $task->execute($directory, $name, $student);
    if (!$result['verified']) {
        securityJson($result['timedOut'] ? 504 : 422, $result);
    }
    $id = bin2hex(random_bytes(16));
    $_SESSION['jobs'][$id] = ['directory' => $directory, 'files' => $result['files']];
    foreach ($result['files'] as $artifact => &$file) {
        if ($artifact !== 'key') {
            $file['download'] = '/security-task2.php?job=' . $id . '&artifact=' . $artifact;
        }
    }
    unset($file);
    securityJson(200, $result);
} catch (InvalidArgumentException $error) {
    securityJson(400, ['error' => $error->getMessage()]);
} catch (RuntimeException) {
    securityJson(500, ['error' => 'The Security job could not be completed or verified.']);
}
