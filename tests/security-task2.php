<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/security/Task2.php';

$task = new SecurityTask2();

function check(bool $pass, string $label): void
{
    if (!$pass) {
        throw new RuntimeException($label);
    }
    echo "PASS $label\n";
}

$fixtures = [
    ['text.txt', 'Hala', "a simple text file\r\n"],
    ['binary.bin', 'Hala', implode('', array_map(chr(...), range(0, 255)))],
    ['empty.dat', 'Hala', ''],
    ['File with (spaces).txt', "Hala O'Neil", 'test spaces and punctuation'],
];
$directories = [];
foreach ($fixtures as [$name, $student, $contents]) {
    $job = $task->createJob();
    $directories[] = $job;
    file_put_contents($job . '/' . $name, $contents);
    $result = $task->execute($job, $name, $student);
    check($result['verified'] && $result['exitCode'] === 0 && count($result['files']) === 5
        && $result['files']['key']['name'] === $student . 'key.hex'
        && $result['files']['encrypted']['name'] === $name . '.enc'
        && $result['files']['originalHash']['name'] === $name . '.sha256'
        && $result['files']['decrypted']['name'] === $name . '.dec'
        && $result['files']['decryptedHash']['name'] === $name . '.dec.sha256'
        && file_get_contents($job . '/' . $name . '.dec') === $contents
        && file_get_contents($job . '/' . $name . '.enc') !== $contents
        && preg_match('/\A[0-9a-f]{64}\r?\n\z/i', file_get_contents($job . '/' . $student . 'key.hex')) === 1
        && file_get_contents($job . '/' . $name . '.sha256') === hash('sha256', $contents, true)
        && file_get_contents($job . '/' . $name . '.dec.sha256') === hash('sha256', $contents, true), $name);
}
check(count(array_unique($directories)) === count($fixtures), 'isolated job directories');
foreach (['../test.txt', 'C:\\test.txt', 'CON.txt', 'test.txt ', 'test.txt.', 'x & whoami', '%PATH%.txt', 'a!b', 'a"b'] as $bad) {
    foreach ([[$bad, 'Hala'], ['test.txt', $bad]] as [$file, $student]) {
        try {
            $task->validateNames($file, $student);
            throw new RuntimeException('Unsafe name accepted.');
        } catch (InvalidArgumentException) {
        }
    }
}
check(true, 'invalid inputs and CMD injection strings rejected');
try {
    $task->artifactPath($directories[0], '../' . basename($directories[1]) . '/binary.bin');
    throw new RuntimeException('File outside job accepted.');
} catch (RuntimeException $error) {
    check($error->getMessage() === 'The expected workspace file is unavailable.', 'cross-job traversal rejected');
}
$job = $task->createJob();
file_put_contents($job . '/fail.txt', 'fixture');
file_put_contents($job . '/fail.txt.enc', 'keep');
$result = $task->execute($job, 'fail.txt', 'Hala');
check(!$result['verified'] && $result['exitCode'] === 1 && $result['files'] === []
    && file_get_contents($job . '/fail.txt.enc') === 'keep', 'real batch failure preserves existing output');
$job = $task->createJob();
file_put_contents($job . '/timeout.txt', 'fixture');
$result = $task->execute($job, 'timeout.txt', 'Hala', 0);
check(!$result['verified'] && $result['timedOut'] && $result['exitCode'] === null && $result['files'] === [],
    'forced deadline reports timeout without exposing artifacts');


$workspace = $task->createJob();
$expired = $task->createJob();
$unmarked = $task->createJob();
unlink($unmarked . '/.netscope-job-v1');
file_put_contents($expired . '/fixture.txt', 'expired job fixture');
file_put_contents($unmarked . '/fixture.txt', 'unmarked fixture');
$active = $task->lease($workspace);
touch($workspace . '/.netscope-job-v1', time() - SecurityTask2::TTL - 60);
touch($expired . '/.netscope-job-v1', time() - SecurityTask2::TTL - 60);
$task->cleanupExpired();
check(is_dir($workspace) && !is_dir($expired) && is_file($unmarked . '/fixture.txt'),
    'expiration skips a locked job and an unmarked directory');
fclose($active);

$job = $task->createJob();
file_put_contents($job . '/child.ps1', '
[IO.File]::WriteAllText((Join-Path (Get-Location) "child-pid.txt"), [string]$PID)
Start-Sleep -Seconds 6
[IO.File]::WriteAllText((Join-Path (Get-Location) "child-escaped.txt"), "late write")
');
file_put_contents($job . '/parent.cmd', "@echo off\r\n\""
    . SecurityTask2::systemTool('WindowsPowerShell/v1.0/powershell.exe')
    . "\" -NoProfile -ExecutionPolicy Bypass -File child.ps1\r\n");
$result = $task->runProcess([SecurityTask2::systemTool('cmd.exe'), '/d', '/c', 'parent.cmd'], $job, 3000);
check($result['timedOut'] && is_file($job . '/child-pid.txt')
    && !is_file($job . '/.termination-unconfirmed'), 'timeout targeted a running CMD child tree');
$pid = trim(file_get_contents($job . '/child-pid.txt'));
$list = $task->runProcess([SecurityTask2::systemTool('tasklist.exe'), '/fi', 'PID eq ' . $pid, '/fo', 'csv', '/nh'],
    $job, 4000);
check($list['exitCode'] === 0 && !preg_match('/","' . preg_quote($pid, '/') . '",/', $list['output'])
    && !is_file($job . '/child-escaped.txt'), 'spawned child PID no longer running');
