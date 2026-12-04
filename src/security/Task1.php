<?php
declare(strict_types=1);

require_once __DIR__ . '/Task2.php';

final class SecurityTask1
{
    public function __construct(private SecurityTask2 $workspace)
    {
    }

    public function prepare(string $student): array
    {
        $this->workspace->validateNames('certificate-input', $student);
        $job = $this->workspace->createJob();
        $lease = $this->workspace->lease($job);
        try {
            $php = realpath(PHP_BINARY);
            $runner = realpath(__DIR__ . '/certificate-console.php');
            $script = realpath(__DIR__ . '/../../Part2-Security/gen_cpp.bat');
            if (!$php || !$runner || !$script || preg_match('/[%!&|<>^"\r\n]/', $php . $runner . $job . $script)) {
                throw new RuntimeException('The console launcher path is unsupported.');
            }
            $launcher = $job . '/run-certificate.cmd';
            $stateCommand = '"' . $php . '" -n "' . $runner . '"';
            // Run the assignment script directly in the visible console.
            $body = "@echo off\r\nsetlocal DisableDelayedExpansion\r\ncd /d \"%~dp0\" || exit /b 1\r\n"
                . $stateCommand . " begin || exit /b 1\r\n"
                . 'call "' . $script . '" "' . $student . "\"\r\n"
                . "set \"CERTIFICATE_EXIT=%ERRORLEVEL%\"\r\n"
                . $stateCommand . " finish %CERTIFICATE_EXIT% || exit /b 1\r\n"
                . "exit /b %CERTIFICATE_EXIT%\r\n";
            if (file_put_contents($launcher, $body, LOCK_EX) === false) {
                throw new RuntimeException('Could not prepare the certificate launcher.');
            }
            return ['directory' => $job, 'student' => $student, 'launcher' => $launcher];
        } finally {
            fclose($lease);
        }
    }

    public function openConsole(array $record): bool
    {
        $lease = $this->workspace->lease($record['directory']);
        try {
            if (is_file($record['directory'] . '/certificate-status.json')
                || is_file($record['directory'] . '/.certificate-active')) {
                return false;
            }
            $launcher = $this->workspace->artifactPath($record['directory'], 'run-certificate.cmd');
        } finally {
            fclose($lease);
        }
        $cmd = SecurityTask2::systemTool('cmd.exe');
        // START opens a separate console. Its exit code confirms dispatch only.
        $command = '"' . $cmd . '" /d /s /v:off /c "start "NetScope Certificates" "' . $launcher . '""';
        $process = proc_open($command, [['file', 'NUL', 'r'], ['file', 'NUL', 'w'], ['redirect', 1]],
            $pipes, $record['directory'], null, ['bypass_shell' => true]);
        return is_resource($process) && proc_close($process) === 0;
    }

    public function verify(array $record): array
    {
        $job = $record['directory'];
        try {
            $lease = $this->workspace->lease($job);
        } catch (RuntimeException) {
            return ['state' => 'active-or-unavailable'];
        }
        try {
            if (!is_file($job . '/certificate-status.json')) {
                return ['state' => is_file($job . '/.certificate-active') ? 'active' : 'awaiting-console'];
            }
            $statusFile = $this->workspace->artifactPath($job, 'certificate-status.json');
            $status = json_decode(file_get_contents($statusFile) ?: '', true);
            if (($status['exitCode'] ?? null) !== 0) {
                return ['state' => 'failed', 'exitCode' => $status['exitCode'] ?? null];
            }

            $student = $record['student'];
            $cert = $student . 'Certificate.pem';
            $public = $student . 'PublicKey.pem';
            $privatePath = $this->workspace->artifactPath($job, $student . 'PrivateKey.pem');
            $header = fopen($privatePath, 'rb');
            if ($header === false) {
                throw new RuntimeException('Could not verify private-key format.');
            }
            try {
                $encrypted = trim(fgets($header, 128) ?: '') === '-----BEGIN ENCRYPTED PRIVATE KEY-----';
            } finally {
                fclose($header);
            }
            $certPath = $this->workspace->artifactPath($job, $cert);
            $publicPath = $this->workspace->artifactPath($job, $public);
            $openssl = realpath(__DIR__ . '/../../tools/git-openssl-3.2.4/usr/bin/openssl.exe');
            if ($openssl === false) {
                throw new RuntimeException('Portable OpenSSL is unavailable.');
            }
            $self = $this->workspace->runProcess([$openssl, 'verify', '-check_ss_sig', '-CAfile',
                $cert, $cert], $job, 5000);
            $meta = $this->workspace->runProcess([$openssl, 'x509', '-in', $cert, '-noout',
                '-subject', '-issuer', '-nameopt', 'sep_multiline,sname', '-dates',
                '-fingerprint', '-sha256'], $job, 5000);
            $pub = $this->workspace->runProcess([$openssl, 'x509', '-in', $cert, '-pubkey', '-noout'], $job, 5000);
            preg_match('/subject=\s*(.*?)\s*issuer=\s*(.*?)\s*notBefore=/s', $meta['output'], $names);
            $subject = $names[1] ?? '';
            preg_match('/^\s*CN\s*=\s*(.+)$/m', $subject, $commonName);
            preg_match('/^\s*O\s*=\s*(.+)$/m', $subject, $organization);
            preg_match('/^\s*OU\s*=\s*(.+)$/m', $subject, $unit);
            $fields = trim($commonName[1] ?? '') === $student
                && preg_match('/[0-9]/', $organization[1] ?? '')
                && preg_match('/[A-Za-z]/', $organization[1] ?? '')
                && trim($unit[1] ?? '') !== '';
            preg_match('/^notBefore=(.+)$/m', $meta['output'], $before);
            preg_match('/^notAfter=(.+)$/m', $meta['output'], $after);
            preg_match('/^sha256 Fingerprint=(.+)$/im', $meta['output'], $fingerprint);
            $start = strtotime(trim($before[1] ?? ''));
            $end = strtotime(trim($after[1] ?? ''));
            $valid = $start !== false && $end !== false && $start <= time() && time() < $end;
            $selfSigned = $self['exitCode'] === 0 && $meta['exitCode'] === 0
                && $subject !== '' && $subject === ($names[2] ?? null);
            $exported = $pub['exitCode'] === 0 && str_contains($pub['output'], '-----BEGIN PUBLIC KEY-----')
                && str_replace("\r", '', trim($pub['output'])) === str_replace("\r", '', trim(file_get_contents($publicPath) ?: ''));
            $verified = $encrypted && $fields && $valid && $selfSigned && $exported;
            return ['state' => $verified ? 'verified' : 'verification-failed', 'exitCode' => 0,
                'subjectFields' => (bool) $fields, 'valid' => $valid, 'selfSigned' => $selfSigned,
                'encryptedPrivateKey' => $encrypted, 'exportedPublicKeyMatches' => $exported,
                'privateKeyMatches' => null, 'notBefore' => trim($before[1] ?? ''),
                'notAfter' => trim($after[1] ?? ''), 'fingerprint' => trim($fingerprint[1] ?? ''),
                'files' => $verified ? ['certificate' => ['name' => $cert, 'bytes' => filesize($certPath)]] : []];
        } finally {
            fclose($lease);
        }
    }
}
