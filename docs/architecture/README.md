# NetScope architecture

![NetScope Part 1 architecture](netscope.svg)

[Open the interactive diagram](netscope.html) by downloading the HTML file and opening it in a browser. GitHub displays HTML source rather than running this viewer. The viewer is standalone and offers themes, motion controls, and source-linked component details.

## Components and communication

| Component | Responsibility |
| --- | --- |
| Browser console | Displays System and TCP pages; sends HTTP requests; keeps chart observations in browser session storage. |
| PHP SNMP manager | Runs the two page controllers, shared read loop, rendering helpers, and validated System editor. |
| Local connection settings | Supplies host, community, timeout, and retries from ignored `config/local.php`, outside the public document root. |
| Server-owned OID catalog | Defines six System scalars and fourteen TCP scalars; only contact, name, and location are editable. |
| Windows SNMP Agent | Answers SNMP v2c requests and enforces community/access permissions. |

The manager box groups cooperating PHP modules; it is not an additional service or file. Arrows to settings and the OID catalog represent PHP loading local files. The two arrows toward the agent distinguish ordinary reads from validated writes with verification; both use the PHP SNMP extension. Agent replies return to PHP, which renders HTML for the browser.

## Read path

1. The browser requests `/` for System or `/tcp.php` for TCP.
2. The controller loads local settings and its server-owned object definitions.
3. `readSnmpObjects()` in `src/snmp-client.php` sends one `snmp2_get()` request per object. An individual failure does not stop the remaining reads.
4. The controller renders values, timestamps, and per-object status into HTML.
5. JavaScript can fetch that HTML and replace the workspace. Normal page navigation also works without JavaScript.

## Write path

1. A System form sends a field name, value, and CSRF token by HTTP POST.
2. `updateSystemField()` validates the token, editable-field allowlist, and 0–255 printable ASCII characters. The server selects the OID and SNMP string type.
3. PHP sends `snmp2_set()`. The agent must permit the write; a READ ONLY community rejects it.
4. After an acknowledged SET, `readSystemText()` sends a new GET. Success requires an exact match with the submitted value. An unconfirmed update is reported explicitly, without claiming rollback.
5. The controller stores feedback in the PHP session and redirects with HTTP 303 to a fresh System read.

## Deployment and scope

The documented lab uses a local PHP server on port 8080, or port 8081 through IntelliJ, with `public/` as its document root. The default agent is `127.0.0.1` on the same workstation; the configured host can change. SNMP uses UDP port 161. HTTP and SNMP are separate protocols, even on one machine.

There is no database or cloud backend. Chart observations are browser-session history, not a server monitoring database. Setup scripts, tests, packaging tools, and Part 2 OpenSSL work are outside this runtime overview.

## Diagram source and maintenance

The diagram was authored with the installed **Archify** skill. `netscope.architecture.json` is its editable source, `netscope.html` is the interactive artifact, and `netscope.svg` is the static documentation image. Component references are pinned to application revision `24792edad9de8a1b33fb838bbe6a68685e2e5e94`; no real community value is embedded.

When runtime behavior changes, inspect the affected source, update the repository revision and citations in the JSON, regenerate with Archify's `finalize architecture` command using the repository root, and export a new SVG. Review the read and write paths before replacing documentation artifacts.

## Verification

Archify's schema, pinned repository evidence, delivery, and static artifact checks passed, with no composition warnings or relationship crossings. The exported SVG was reviewed as a raster preview with its light-theme CSS variables resolved for the preview renderer. The read, write, reply, and local-file arrows match the source paths described above.

Full automated browser verification remains incomplete: Archify's temporary Chrome/Edge process cleanup reported that the browser did not exit. The SVG export completed before the same cleanup error. This is a diagram-tool verification limitation, not a live SNMP application test result.
