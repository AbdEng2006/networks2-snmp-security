# Run Part 1 on your Windows workstation

The complete Part 1 application is shared through `main`. Each student needs PHP with SNMP and a local Windows SNMP Agent. A Git pull downloads source code; it does not install Windows features, PHP binaries or another student's private connection settings.

## 1. Get the project

For a first checkout, use an ASCII-only location to avoid PHP configuration-path issues:

```powershell
git clone https://github.com/AbdEng2006/networks2-snmp-security.git C:\Projects\NetScope
Set-Location C:\Projects\NetScope
```

For an existing checkout, commit or otherwise preserve your own changes before updating:

```powershell
git switch main
git pull --ff-only origin main
```

If Git reports local changes or diverged history, stop and resolve them together. Do not use a hard reset to discard a teammate's work.

## 2. Configure PHP

Use PHP 8+ with `snmp2_get()` and `snmp2_set()` enabled. The original workstation was verified with PHP 8.5.13 NTS x64. You can reuse a working PHP interpreter or download an appropriate x64 NTS ZIP from [official Windows PHP downloads](https://windows.php.net/download/). Follow its runtime prerequisites and verify the published SHA-256 before extracting.

For the repository's portable layout:

1. Extract PHP into `tools/php/`, so `tools/php/php.exe` exists.
2. Copy `php.ini-development` to `php.ini` in that folder.
3. Set `extension_dir="ext"` and enable `extension=snmp` in that `php.ini`.
4. Keep the distribution's DLLs in place; do not copy only `php.exe`.

Check from the repository root:

```powershell
.\scripts\php.bat -v
.\scripts\php.bat --ini
.\scripts\php.bat -r "var_dump(function_exists('snmp2_get'), function_exists('snmp2_set'));"
```

Both function checks must print `bool(true)`. If an extension cannot load, check its matching PHP build, extension path, runtime prerequisites and DLL dependencies. See [PHP SNMP installation](https://www.php.net/manual/en/snmp.installation.php). PHP binaries and `php.ini` stay local under ignored `tools/`.

## 3. Configure the Windows SNMP Agent

In an Administrator PowerShell window:

```powershell
Get-WindowsCapability -Online -Name 'SNMP.Client*'
```

Only if its state is `NotPresent`, run:

```powershell
Add-WindowsCapability -Online -Name 'SNMP.Client~~~~0.0.1.0'
```

Wait for completion. Open `services.msc`, then **SNMP Service > Properties > Security**. Add your own community with **READ WRITE** rights; select **Accept SNMP packets from these hosts** and add `127.0.0.1`. Apply, then restart the SNMP service. `SNMPTrap` is a different service.

The default lab uses the same workstation for manager and agent. Do not expose the local web server or broadly open SNMP access. SNMP v2c does not encrypt the community. Normal PHP operation does not need an elevated IDE.

## 4. Save your own connection settings

Back in the project folder, in normal PowerShell:

```powershell
powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\configure-snmp.ps1
```

Enter the community you configured on your agent. Input is hidden. This creates ignored `config/local.php` for host `127.0.0.1`; an existing file is preserved. Base64 embedding is not encryption. Never paste the community into README files, screenshots or Git commits. `config/example.php` is only a template.

## 5. Launch

```powershell
powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\start.ps1
```

The launcher detects `tools/php/php.exe` first, then PHP on PATH. It checks PHP/SNMP support, local settings, and all 20 read-only agent requests before starting the local server. Expected: `System: 6/6` and `TCP: 14/14`. Failed checks stop startup with a diagnostic; no settings are changed by this check.

Open [System overview](http://127.0.0.1:8080/) or [TCP telemetry](http://127.0.0.1:8080/tcp.php). Keep the terminal open; Ctrl+C stops the server. To select another port or installed interpreter:

```powershell
powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\start.ps1 -Port 8082
powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\start.ps1 -PhpPath 'C:\PHP\php.exe'
```

An explicitly selected interpreter uses its own PHP configuration; enable SNMP there. For IntelliJ, select your PHP interpreter and the shared **SNMP Lab** Run configuration, then open port 8081. Avoid the IDE preview on port 63342. See [Windows/IntelliJ troubleshooting](windows-setup.md).

## 6. Verify your workstation

Confirm all six System fields and fourteen TCP rows. For a write test, record the existing Location, save a harmless temporary value, confirm verified feedback, then restore the original. READ ONLY permits reads but rejects writes. Chart observations start in your browser session; there is no shared database or fake telemetry.

The previous machine's verification is evidence for that machine, not proof that your workstation is configured. Share error messages and counts when troubleshooting, without the community. For implementation details, see the [Part 1 guide](part-1-guide.md) and [architecture](architecture/README.md).
