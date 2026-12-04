# NetScope

### SNMP management and local network security

**Computer Networks 2 · Assignment 2 · Fall 2026**

NetScope is a PHP SNMP v2c manager with a complete System workspace and TCP telemetry explorer. It reads a real agent, verifies configuration changes with GET readback, and presents the results in a responsive technical console.

**Part 1** covers SNMP System and TCP Statistics. **Part 2** provides the required standalone CMD scripts and an optional Security GUI.

## Features

### System management

- All six required System objects: description, object ID, management uptime, contact, name, and location.
- System Services intentionally excluded.
- Validated updates to contact, name, and location with exact GET verification.
- CSRF-protected forms, server-owned OID allowlist, safe output, and Post/Redirect/Get.
- Device identity, access labels, copy controls, per-object errors, and raw response diagnostics.

### TCP telemetry

- All 14 required MIB-II TCP scalar objects, using `snmp2_get()` in a loop.
- Object 13, the TCP connection table, is never queried.
- ID, object name, numeric OID, description, returned type, value, and status.
- Search and category filters with a clear empty state.
- Actual established-connection observations and cumulative segment comparisons.
- Correct zero/unavailable distinction and preservation of negative agent values.

### Interface

- Graphite/emerald dark theme and an optional light theme.
- Responsive desktop/sidebar and mobile navigation.
- Refresh without a full document reload; optional 10/30/60-second polling.
- Real session history, loading progress, verified-save feedback, hover/focus transitions, and reduced-motion support.
- The SNMP pages support core navigation, reads, and forms without JavaScript. The Security GUI requires JavaScript.
- Locally vendored icons; no CDN, database, account, or build step at runtime.

### Security

- Certificates and encryption round trips use the original assignment scripts and portable OpenSSL 3.2.4.
- The [standalone CMD guide](Part2-Security/SECURITY_README.md) covers installation, certificate exchange, and both mandatory workflows.
- The [optional Security GUI guide](Part2-Security/GUI_BACKEND.md) covers local jobs, interactive CMD fallback, uploads, downloads, and verification.

## Quick start

Install [Git for Windows](https://git-scm.com/install/windows), then clone the repository in PowerShell.

```powershell
git --version
git clone https://github.com/AbdEng2006/networks2-snmp-security.git
cd networks2-snmp-security
```

For the optional GUI, switch to a checkout containing it. Once the feature branch is published, run `git switch --track origin/feature/security-gui` from a fresh clone, or `git switch feature/security-gui` if you already have that local branch.

**New teammate? Start with [Clone, configure and run on Windows](docs/teammate-setup.md).** It includes first checkout, safe updates, PHP/SNMP prerequisites, private settings and workstation verification. After setup, launch with:

```powershell
powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\start.ps1
```

The launcher performs read-only environment/agent checks before starting. PHP binaries and your community must be configured locally; they are not downloaded by Git.

### 1. Prepare the workstation

Follow [Windows setup](docs/windows-setup.md) to install PHP with SNMP and configure the Windows SNMP Agent. The tested runtime is PHP 8.5.13 NTS x64. Portable binaries live in ignored `tools/php/` and are not included in a clone or source archive.

The agent must permit the intended manager and the required writes. For this same-machine lab, manager and agent communicate using `127.0.0.1`.

### 2. Save local settings

From PowerShell in the project root:

```powershell
powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\configure-snmp.ps1
```

Enter the agent community at the hidden prompt. This creates ignored `config/local.php`; an existing file is preserved. `config/example.php` shows the expected structure without real credentials.

### 3. Verify the agent

```powershell
.\scripts\php.bat scripts/check-part1.php
```

Expected on a fully supported agent:

```text
System: 6/6 objects received
TCP: 14/14 objects received
Read-only check; no settings were changed.
```

### 4. Start NetScope

```powershell
.\scripts\php.bat -d display_errors=0 -S 127.0.0.1:8080 -t public
```

Open [System overview](http://127.0.0.1:8080/) or [TCP telemetry](http://127.0.0.1:8080/tcp.php). Open [Security](http://127.0.0.1:8080/security.php) for Part 2. Keep the terminal open and stop with `Ctrl+C`.

**IntelliJ:** configure the default PHP interpreter, select **SNMP Lab**, and press Run. Its local URL is [http://127.0.0.1:8081/](http://127.0.0.1:8081/). Use the application root, not the IDE preview URL on port 63342. Run only one server per port.

### Security without an SNMP Agent

Install the PHP runtime and the [portable OpenSSL bundle](Part2-Security/SECURITY_README.md#set-up-portable-openssl). Use the direct PHP server command above, then open `/security.php` on the same loopback address and port. The direct server command works without an SNMP connection. Use the direct command when the agent is unavailable because `start.ps1` runs agent checks before launch. For standalone Part 2, CMD and the portable bundle are sufficient alongside the standard Windows tools listed in the Part 2 guide.

## Architecture

![NetScope Part 1 architecture](docs/architecture/netscope.svg)

The browser exchanges HTTP requests and rendered HTML with PHP. PHP communicates with the configured SNMP Agent, using server-owned OIDs and local connection settings. A save requires validation, SET acknowledgement, and an exact GET readback before success is reported.

Open the [interactive Archify diagram](docs/architecture/netscope.html) after downloading it, or read the [architecture walkthrough](docs/architecture/README.md). The diagram covers implemented Part 1; Part 2 is outside its scope.

| Source | Responsibility |
| --- | --- |
| `public/index.php` | System controller, editing, and presentation |
| `public/tcp.php` | TCP statistics and presentation |
| `public/assets/` | Themes, responsive layout, interactions, chart, vendored icons |
| `public/security.php` | Optional Security page |
| `public/security-task2.php` | Local Security JSON endpoint and artifact downloads for both tasks |
| `src/security/` | Certificate launcher and verification, Task 2 execution, and private workspaces |
| `Part2-Security/` | Standalone CMD scripts and Security documentation |
| `config/` | Example settings and ignored local SNMP settings |
| `docs/` | Setup, design, assignment guides, and verification records |
| `tools/` | Ignored local PHP and portable OpenSSL installations |
| `src/web.php` | Shared SNMP page shell, request validation, escaping |
| `src/snmp-client.php` | Configuration validation and independent read loop |
| `src/system-objects.php` | Six System definitions and write flags |
| `src/tcp-objects.php` | Fourteen TCP definitions and categories |
| `src/system-editor.php` | Input validation, SET, exact readback |
| `scripts/` | PHP launcher, local setup, live read-only diagnostics |
| `tests/` | Isolated SNMP and Windows Security backend tests |
| `.run/SNMP Lab.run.xml` | Shared IntelliJ server configuration |

## Tests and verification

Run isolated tests without loading the real SNMP extension:

```powershell
.\tools\php\php.exe -n tests/system-editor.php
.\tools\php\php.exe -n tests/snmp-client.php
```

Live verification passed for System 6/6, TCP 14/14, and all three writable fields. Temporary values were restored and checked. Browser testing covered navigation, themes, filtering, search, manual/automatic refresh, actual history, mobile layout, and verified saving. See the [verification record](docs/verification.md) for evidence and limits.

The Security GUI review verified both CMD-backed workflows and live SNMP refreshes at 6/6 System readings and 14/14 TCP readings. The final GUI review exercised editor rejection without sending a valid SNMP write. See the [GUI verification record](Part2-Security/GUI_BACKEND.md#tested-results-and-limits) for the Security evidence and remaining limits.

## Documentation

- [Part 1 guide](docs/part-1-guide.md): operation, architecture, semantics, and presentation sequence.
- [Windows and IntelliJ setup](docs/windows-setup.md): prerequisites and troubleshooting.
- [Requirements checklist](docs/requirements.md): assignment scope and submission notes.
- [Design system](docs/design-system.md): layout, themes, motion, and interaction rules.
- [Collaboration](docs/collaboration.md): proposed responsibilities, branches, and review.
- [Development plan](docs/development-plan.md): implementation progress and remaining work.
- Learning milestones: [first page](docs/lesson-01-web-description.md), [six objects](docs/lesson-02-system-group.md), [verified editing](docs/lesson-03-system-editing.md).

## Important behavior

- Editing accepts 0–255 printable ASCII characters. An empty value clears the selected field.
- An unacknowledged SET may have reached the agent; inspect the value before retrying. No multi-field transaction or automatic rollback is claimed.
- TCP counts are agent counters, not throughput rates. History contains only actual observations in the current browser session; it is not continuous monitoring.
- Automatic refresh pauses while the document is hidden, a request is pending, or an editor is open/dirty.
- Unknown objects and partial failures remain visible as unavailable; no sample values replace them.
- Management uptime is not necessarily Windows uptime. Raw agent values are retained in diagnostics/table output.

## Credentials and source distribution

Never commit `config/local.php`, communities, private keys, or personal certificate data. Local settings, runtime tools, IDE state, output archives, cryptographic outputs, and instructor originals are ignored by Git. Base64 in the local setup file is safe string embedding, not encryption.

The PHP server binds to loopback for this lab. This is not an authenticated production administration service. SNMP v2c does not encrypt communities in transit.

The Part 1 source archive is generated under ignored `output/part1/`. It excludes configuration secrets, runtime binaries, user screenshots, and `.git`. Recreate local settings and install the runtime on another workstation before running it.

Regenerate the archive from PowerShell:

```powershell
powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\package-part1.ps1
```

Lucide 0.468.0 is distributed with its license in `public/assets/vendor`. No project-wide license has been selected. Both students must satisfy the course submission rules individually; a video is only needed if requested by the teaching assistant.
