<?php
declare(strict_types=1);

final class SecurityTask2
{
    public const MAX_BYTES = 16 * 1024 * 1024;
    private const SUFFIXES = ['encrypted' => '.enc', 'originalHash' => '.sha256',
        'decrypted' => '.dec', 'decryptedHash' => '.dec.sha256'];

    public const TTL = 86400;
    private const LEASE = '.netscope-job-v1';

    public function createJob(): string
    {
        $base = realpath(sys_get_temp_dir());
        if ($base === false) {
            throw new RuntimeException('The Windows temporary directory is unavailable.');
        }
        $job = $base . DIRECTORY_SEPARATOR . 'netscope-security-' . bin2hex(random_bytes(16));
        if (!mkdir($job, 0700)) {
            throw new RuntimeException('Could not create a Security workspace.');
        }
        $identity = $this->runProcess([self::systemTool('whoami.exe'), '/user', '/fo', 'csv', '/nh'], $job, 5000);
        if ($identity['exitCode'] !== 0 || !preg_match('/"(S-\d+(?:-\d+)+)"/', $identity['output'], $match)) {
            throw new RuntimeException('Could not identify the Windows account for this workspace.');
        }
        $acl = $this->runProcess([self::systemTool('icacls.exe'), $job, '/inheritance:r',
            '/grant:r', '*' . $match[1] . ':(OI)(CI)F'], $job, 5000);
        if ($acl['exitCode'] !== 0) {
            throw new RuntimeException('Could not restrict workspace access.');
        }
        if (file_put_contents($job . '/' . self::LEASE, "netscope-security-v1\n", LOCK_EX) === false) {
            throw new RuntimeException('Could not initialize the workspace lease.');
        }
        return $job;
    }

    public function lease(string $job)
    {
        $path = $job . '/' . self::LEASE;
        if (!$this->isJob($job) || is_link($path) || !is_file($path)) {
            throw new RuntimeException('Workspace is unavailable.');
        }
        $handle = @fopen($path, 'r+b');
        if ($handle === false) {
            throw new RuntimeException('Workspace is unavailable.');
        }
        if (!flock($handle, LOCK_EX | LOCK_NB) || stream_get_contents($handle) !== "netscope-security-v1\n") {
            fclose($handle);
            throw new RuntimeException('Workspace is active or expired.');
        }
        @touch($path);
        return $handle;
    }

    private function isJob(string $job): bool
    {
        $root = realpath(sys_get_temp_dir());
        $resolved = realpath($job);
        return $root !== false && $resolved !== false && strcasecmp($resolved, $job) === 0
            && strcasecmp(dirname($resolved), $root) === 0 && !is_link($job)
            && preg_match('/\Anetscope-security-[a-f0-9]{32}\z/', basename($job)) === 1;
    }

    public function cleanupExpired(): int
    {
        $removed = 0;
        foreach (glob(sys_get_temp_dir() . '/netscope-security-*', GLOB_ONLYDIR) ?: [] as $candidate) {
            $parent = realpath(dirname($candidate));
            if ($parent === false) {
                continue;
            }
            $job = $parent . DIRECTORY_SEPARATOR . basename($candidate);
            $path = $job . '/' . self::LEASE;
            clearstatcache(true, $path);
            if (!$this->isJob($job) || is_link($path) || !is_file($path)
                || filemtime($path) > time() - self::TTL) {
                continue;
            }
            $handle = @fopen($path, 'r+b');
            if ($handle === false) {
                continue;
            }
            $expired = false;
            $entries = [];
            if (flock($handle, LOCK_EX | LOCK_NB)) {
                clearstatcache(true, $path);
                $marker = stream_get_contents($handle);
                $entries = array_diff(scandir($job) ?: [], ['.', '..', self::LEASE]);
                $flat = true;
                foreach ($entries as $entry) {
                    $file = $job . DIRECTORY_SEPARATOR . $entry;
                    if (is_link($file) || !is_file($file) || realpath($file) !== $file) {
                        $flat = false;
                        break;
                    }
                }
                if ($flat && !in_array('.certificate-active', $entries, true)
                    && !in_array('.termination-unconfirmed', $entries, true) && in_array($marker, ["netscope-security-v1\n", "expired\n"], true)
                    && filemtime($path) <= time() - self::TTL) {
                    // Tombstone the lease before releasing it so no new work can start.
                    $expired = rewind($handle) && ftruncate($handle, 0)
                        && fwrite($handle, "expired\n") === 8 && fflush($handle);
                }
            }
            fclose($handle);
            if (!$expired) {
                continue;
            }
            $clean = true;
            foreach ($entries as $entry) {
                $file = $job . DIRECTORY_SEPARATOR . $entry;
                if (is_file($file) && !is_link($file) && realpath($file) === $file && !@unlink($file)) {
                    $clean = false;
                }
            }
            if ($clean && @unlink($path) && @rmdir($job)) {
                $removed++;
            }
        }
        return $removed;
    }

    public function validateNames(string $filename, string $student): void
    {
        foreach ([$filename, $student] as $name) {
            if (!preg_match("/\A[A-Za-z0-9][A-Za-z0-9 ._'()-]{0,119}\z/D", $name)
                || str_ends_with($name, '.') || str_ends_with($name, ' ')
                || preg_match('/\A(?:CON|PRN|AUX|NUL|COM[0-9]|LPT[0-9]) *(?:\.|\z)/i', $name)) {
                throw new InvalidArgumentException('Use a supported Windows filename and student name without shell characters or paths.');
            }
        }
        if (strcasecmp($filename, $student . 'key.hex') === 0) {
            throw new InvalidArgumentException('The input name conflicts with the required key filename.');
        }
    }

    public function execute(string $job, string $filename, string $student, int $timeoutMs = 30000): array
    {
        $this->validateNames($filename, $student);
        $this->artifactPath($job, $filename);
        $script = realpath(__DIR__ . '/../../Part2-Security/encdec.bat');
        $cmd = self::systemTool('cmd.exe');
        if ($script === false || preg_match('/[%!&|<>^"\r\n]/', $script . $cmd)) {
            throw new RuntimeException('The batch script or its installation path is unsupported.');
        }

        // Only validated names enter CMD. /s strips the outer quotes; /d disables AutoRun.
        $command = '"' . $cmd . '" /d /s /v:off /c ""' . $script
            . '" "' . $filename . '" "' . $student . '""';
        $run = $this->runProcess($command, $job, $timeoutMs);
        $ok = $run['exitCode'] === 0 && !$run['timedOut']
            && str_contains($run['output'], 'File and SHA-256 comparisons passed.');
        $files = [];
        if ($ok) {
            foreach (self::SUFFIXES as $kind => $suffix) {
                $name = $filename . $suffix;
                $size = filesize($this->artifactPath($job, $name));
                if ($size === false || (str_ends_with($kind, 'Hash') && $size !== 32)) {
                    throw new RuntimeException('An output file failed verification.');
                }
                $files[$kind] = ['name' => $name, 'bytes' => $size];
            }
            $key = $this->artifactPath($job, $student . 'key.hex');
            $keySize = filesize($key);
            if (!in_array($keySize, [64, 65, 66], true)
                || !preg_match('/\A[0-9a-f]{64}(?:\r?\n)?\z/i', file_get_contents($key) ?: '')) {
                throw new RuntimeException('The generated key file has an unexpected size.');
            }
            $files['key'] = ['name' => $student . 'key.hex', 'bytes' => $keySize];
        }
        return ['verified' => $ok, 'exitCode' => $run['exitCode'], 'timedOut' => $run['timedOut'],
            'fileComparison' => $ok ? 'passed' : 'unconfirmed',
            'hashComparison' => $ok ? 'passed' : 'unconfirmed', 'files' => $files];
    }

    public function artifactPath(string $job, string $name): string
    {
        $root = realpath($job);
        $candidate = $job . DIRECTORY_SEPARATOR . $name;
        clearstatcache(true, $candidate);
        $path = realpath($candidate);
        if ($root === false || $path === false || !is_file($path) || is_link($candidate)
            || strcasecmp(dirname($path), $root) !== 0 || basename($path) !== $name) {
            throw new RuntimeException('The expected workspace file is unavailable.');
        }
        return $path;
    }

    public static function systemTool(string $name): string
    {
        $path = realpath(getenv('SystemRoot') . '/System32/' . $name);
        if ($path === false) {
            throw new RuntimeException('A required Windows executable is unavailable.');
        }
        return $path;
    }

    public function runProcess(array|string $command, string $job, int $timeoutMs): array
    {
        // File-backed output avoids blocking on Windows process pipes.
        $log = $job . DIRECTORY_SEPARATOR . bin2hex(random_bytes(12)) . '.log';
        $process = proc_open($command, [['file', 'NUL', 'r'], ['file', $log, 'wb'], ['redirect', 1]],
            $pipes, $job, null, ['bypass_shell' => true]);
        if (!is_resource($process)) {
            throw new RuntimeException('Could not start the Security process.');
        }
        $deadline = hrtime(true) + $timeoutMs * 1000000;
        $timedOut = false;
        try {
            do {
                $status = proc_get_status($process);
                if (!$status['running']) {
                    break;
                }
                if (hrtime(true) >= $deadline) {
                    $timedOut = true;
                    $killer = proc_open([self::systemTool('taskkill.exe'), '/pid', (string) $status['pid'],
                        '/t', '/f'], [['file', 'NUL', 'r'], ['file', 'NUL', 'w'], ['redirect', 1]],
                        $unused, $job, null, ['bypass_shell' => true]);
                    if (!is_resource($killer) || proc_close($killer) !== 0) {
                        proc_terminate($process);
                        file_put_contents($job . '/.termination-unconfirmed', 'Retain for manual inspection.');
                    }
                    break;
                }
                usleep(10000);
            } while (true);
        } finally {
            proc_close($process);
            $output = is_file($log) ? file_get_contents($log, false, null, 0, 8192) : '';
            if (is_file($log)) {
                unlink($log);
            }
        }
        return ['exitCode' => $timedOut ? null : $status['exitcode'],
            'timedOut' => $timedOut, 'output' => $output ?: ''];
    }
}
