# Optional Security GUI

The GUI runs the original batch files in isolated Windows workspaces. The [standalone CMD workflows](SECURITY_README.md) remain the assignment workflows.

## Run the GUI

Install PHP and [portable OpenSSL 3.2.4](SECURITY_README.md#set-up-portable-openssl). Start the [loopback PHP server](../README.md#quick-start), enable JavaScript, and open **Security** using the literal address `127.0.0.1` and the server port. PHP process execution and the standard Windows CMD, Notepad, and FC.exe tools must be available. The Security page does not load SNMP configuration or make SNMP calls.

### Task 1 — Certificates

1. Enter your actual student name and choose **Open certificate console**.
2. Enter the passphrase and [certificate subject details](SECURITY_README.md#generate-the-files) in CMD. Keep the passphrase out of the browser and use the form name as the certificate Common Name.
3. If CMD did not open, paste the displayed **Manual CMD fallback** command into Windows CMD. Use one console per job. Keep the Security tab open and use **Check result** if needed.
4. The original script opens all three PEM files in Notepad. The GUI reports the exit code, subject checks, self-signature, dates, fingerprint, exported public-key match, and encrypted private-key format. The subject check compares the Common Name with the form name and checks the format or presence of Organization and Organizational Unit. Enter and review your actual details in CMD. The private key is not decrypted or checked against the certificate.
5. Download the certificate before the workspace expires and follow the [certificate exchange instructions](SECURITY_README.md#exchange-certificates). The GUI only offers the certificate for download.

### Task 2 — Encryption & Hashing

1. Enter your name, choose an existing file, and select **Run encryption and verify**.
2. Check the exit code and both comparisons. The original batch file performs the [seven assignment operations](SECURITY_README.md#task-2--encryption-decryption-and-sha-256-hashing).
3. Download the encrypted file, original binary hash, decrypted file, and decrypted binary hash from the successful result. The key is listed by name and size without a download. Each submission gets a separate workspace.

The tested PHP configuration allows **2 MiB per file**. The page displays the effective limit after PHP upload and POST limits are applied. Student names and filenames must contain 1–120 ASCII characters and start with a letter or digit. Internal spaces, dots, underscores, apostrophes, parentheses, and hyphens are allowed. The validator rejects trailing dots or spaces, Windows device names, paths, shell characters, and input names that would collide with the key filename. Accepted names are preserved.

For direct control of the Task 2 secret, use standalone CMD in a private folder. To locate a GUI-created key, use local Windows file access from the same account and find the matching names and creation time under `%TEMP%\netscope-security-*`. Keep keys out of Git, screenshots, and shared folders.

## Protection and workspace lifetime

- The page and JSON endpoint (`/security-task2.php`) require IPv4 loopback and the expected Host. POST requests require the same Origin and a session CSRF token. Downloads require the owning session and an approved artifact name.
- Randomly named workspaces live outside the public directory. Windows access is restricted to the server account. Names are validated before invoking CMD, and downloads must resolve inside the job directory.
- Task 2 has a 30-second process deadline and attempts Windows process-tree termination on timeout. Unconfirmed termination leaves the workspace available for inspection.
- Backend requests trigger expiration after 24 hours of inactivity. Cleanup skips active leases, certificate-active markers, unmarked folders, unexpected nested content, and jobs with unconfirmed termination. Closing the server delays cleanup. An interrupted certificate job can retain its active marker. Start a fresh job in that case. Reloading or leaving the page can clear its current result panel while the workspace remains on disk.

## Tested results and limits

| Check | Evidence |
| --- | --- |
| Task 1 | Synthetic GUI launch and manual fallback completed. The fallback recorded exit code 0 and opened all three PEM files in Notepad. Subject, 30-day validity, self-signature, exported public key, and certificate download were verified. |
| Task 2 | Chrome accepted text, binary, empty, and spaced filenames. It rejected an unsupported name and a file one byte above 2 MiB. Both comparisons passed on valid runs. Mouse and keyboard downloads succeeded on the same job. An earlier 404 did not recur, and its cause remains unconfirmed. |
| Request and process controls | Tests covered Host, Origin, CSRF, session ownership, secret-download denial, name and path validation, isolation, preservation of existing outputs, process-tree termination, and cleanup exclusions. |
| SNMP independence | Task 2 completed on a separate PHP instance without the SNMP extension while both SNMP pages reported unavailable readings. The real Windows service remained running. |
| UI | The three pages were checked at 1920×1080, 1366×768, 768×1024, and 390×844 in both themes. No horizontal overflow or console errors were observed in the sampled checks. Security was captured in both themes. Full accessibility coverage and the complete screenshot set remain unverified. |

Run the Windows Task 2 backend tests from the repository root with `.\tools\php\php.exe -n tests/security-task2.php`. They use synthetic fixtures in temporary jobs and do not require SNMP.
