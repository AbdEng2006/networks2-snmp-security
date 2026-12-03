# NetScope: Part 1 operation and architecture

## Scope

Part 1 is a working PHP SNMP v2c manager with two pages. All values originate from the configured agent; no demo telemetry is substituted when reads fail.

| Requirement | Implementation |
| --- | --- |
| System group excluding services | Six scalar objects on `/` |
| Editable contact, name, location | Validated single-field POST, SNMP SET, exact GET verification |
| TCP group excluding table 13 | Fourteen scalar objects on `/tcp.php` |
| `snmp2_get()` loop and array of names | Shared reader and `src/tcp-objects.php` |
| Attractive separate pages/sections | Shared responsive NetScope console |

Part 2 OpenSSL Batch scripts are outside this release's implementation scope.

## Architecture diagram

![NetScope Part 1 architecture](architecture/netscope.svg)

See the [architecture walkthrough](architecture/README.md) for component responsibilities and the read/write paths. Download and open the [interactive Archify diagram](architecture/netscope.html) to inspect source references and component details.

## Start

Complete [Windows setup](windows-setup.md) and create your own ignored `config/local.php`. Then:

```powershell
.\scripts\php.bat -d display_errors=0 -S 127.0.0.1:8080 -t public
```

Open `http://127.0.0.1:8080/` for System, or `/tcp.php` for TCP. IntelliJ's **SNMP Lab** configuration uses port 8081. Keep one server per chosen port. The built-in PHP server is for local lab development.

Check all reads without changing the agent:

```powershell
.\scripts\php.bat scripts/check-part1.php
```

Expected on a fully supported agent: `System: 6/6` and `TCP: 14/14`. Counts and exit status indicate success; credentials and actual system text are not printed by this command.

## System operations

The endpoint summary shows the actual system name and description. Inventory cards expose object identity, OID, current value, and access mode. Management uptime refers to the network management subsystem, not necessarily Windows boot time.

Expand **Edit value** for contact, name, or location. Enter a replacement and choose **Save & verify**. A blank value explicitly clears that field. Inputs accept 0–255 printable ASCII characters. The OID and string type are selected on the server, not supplied by the browser.

CSRF validation, a server-owned allowlist, input checks, and exact plain-value readback are enforced. A successful acknowledgement without matching readback is unconfirmed, not a guaranteed success. If a request loses its acknowledgement, inspect the current value before retrying. Each form updates one field; there is no multi-field transaction or automatic rollback.

JavaScript submits the form without a full reload. Without JavaScript, standard POST/303/GET works. Ordinary refresh never repeats the SET. A token may expire when another tab saves first; refresh that older tab before trying again.

Expand **Request diagnostics** to inspect all six raw responses and per-object durations. Empty values are valid and shown as **Not configured** in summary cards. The raw response remains available in diagnostics.

## TCP operations

The object explorer contains IDs 1–12, 14, and 15. ID 13 and its connection-table contents are excluded. Each row shows object name, numeric scalar OID, description, returned type, value, and read status.

- Search by object name, description, OID, type, or value. Press `/` to focus search.
- Filter by Traffic, Connections, or Configuration; **All objects** restores the full scope.
- Copy buttons copy the displayed text. Clipboard support depends on browser permissions.
- `tcpMaxConn = -1` is shown as dynamic. Other negative agent values are preserved, not silently corrected.
- Zero is a real counter value and is distinct from unavailable data.

The header counters show established connections and cumulative segment counts. Segment bars scale relative to the largest displayed count; they are not throughput or loss-rate measurements. Retransmitted segments are not independent traffic that can be summed with sent segments.

The connection chart collects successful `tcpCurrEstab` observations from this browser session, up to 30 samples per target. It starts empty or with a single actual point. Timestamps use observed times; refresh intervals need not be uniform. It is a browser-session history, not continuous server monitoring. Agent counters can reset or wrap.

## Refresh, appearance, and motion

**Refresh data** obtains a new server snapshot and replaces the workspace without reloading the entire document. The previous snapshot remains visible if the HTTP request fails, with an explicit failure indication. A successful HTTP response can still contain partial or failed SNMP reads; per-object states and counts reflect that.

Automatic refresh is off by default. Choose 10, 30, or 60 seconds. It pauses while the tab is hidden, another request is running, or a System editor is open/dirty. Opening an editor prevents background polling from erasing a draft. Navigation to another page is still a normal user-controlled navigation and does not preserve unsaved drafts.

The theme toggle selects dark or light mode. Preference is local to the browser. Filter, search, interval, and actual chart observations use session storage. Storage is optional; core pages remain usable when it is blocked.

Transitions include entry motion, hover/focus feedback, expanding editors, progress indication, counters, and refreshed charts. `prefers-reduced-motion` disables CSS motion. Navigation, reads, and forms work without JavaScript; search, automatic refresh, chart history, theme persistence, and copy enhancements require it.

## Source layout

```text
public/index.php          System controller/template and POST handling
public/tcp.php            TCP controller/template
public/assets/           Styles, interaction logic, vendored Lucide icons
src/web.php               Shared shell, request validation, output escaping
src/snmp-client.php       Configuration validation and independent GET loop
src/system-objects.php    Six System definitions and write flags
src/tcp-objects.php       Fourteen TCP definitions and categories
src/system-editor.php    Validated SET and exact plain-value readback
config/example.php       Credential-free settings structure
scripts/check-part1.php  Live read-only check of all 20 objects
tests/                    Isolated checks using fake SNMP functions
```

Both pages share one reader and layout. A failed GET records an object error without aborting the remaining requests. Request duration includes local processing and sequential reads, not just network latency. An unreachable agent may take multiple timeout/retry periods to finish.

## Boundaries and release hygiene

The UI does not expose the community. Local settings, runtime binaries, IDE metadata, generated output, and instructor originals remain outside Git. The server document root is only `public`. Unknown routes return 404; TCP rejects non-GET requests with 405.

This is a loopback lab manager, not an authenticated multi-user production console. SNMP v2c does not encrypt the community. Session/CSRF checks protect the form flow but do not add transport encryption or substitute for access control.

Lucide 0.468.0 is vendored locally with its license. No CDN, account, JavaScript build step, database, or external chart service is required at runtime.

## Presentation sequence

1. Start the SNMP service and PHP server, then run the read-only check.
2. Show the System summary and all requested objects.
3. Save a harmless contact/location value, show verified feedback, and restore it if temporary.
4. Show the diagnostics and raw responses.
5. Open TCP and show all 14 rows, types, and ID 13 exclusion.
6. Demonstrate search, category filters, refresh, observed chart points, and theme toggle.
7. Keep the required source and local configuration available for the course demonstration; never publish credentials.
