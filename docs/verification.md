# Part 1 verification record

Verified on the primary Windows workstation on 2026-12-01. Live values are deliberately omitted from this public record.

## Automated isolated checks

```powershell
.\tools\php\php.exe -n tests/system-editor.php
.\tools\php\php.exe -n tests/snmp-client.php
```

`-n` prevents loading the real SNMP extension; fake functions do not contact an agent.

| Check | Result |
| --- | --- |
| Invalid/malformed CSRF and field names | Rejected before SET |
| Readonly or unknown OIDs | Rejected before SET |
| Arrays, controls, non-ASCII, and overlong inputs | Rejected |
| Empty, 255-character, quoted text | Accepted and matched on readback |
| Denied SET, mismatched readback, thrown GET | Correct failure/unconfirmed state |
| Retrieval mode restoration | Passed after success and failure |
| GET failures and unsupported objects | Isolated per object; later reads continue |
| Zero, negative maximum, Counter32 maximum | Preserved correctly |
| TCP scope | Exactly 14 scalars; excludes 13; all use `.0` |
| System scope | Six fields; excludes services; exactly three editable |

PHP syntax and JavaScript syntax were checked. These checks are targeted to data access, write boundaries, and rendering behavior; no full browser automation suite is bundled.

## Live HTTP and agent checks

- System: HTTP 200 and 6/6 actual reads.
- TCP: HTTP 200 and 14/14 actual reads; exactly 14 rendered rows.
- The connection-table instance OID is absent.
- All three redesigned forms accepted temporary values via HTTP POST and passed GET readback.
- Invalid-token feedback was confirmed through HTTP.
- Original contact, name, and location values were restored and verified after every live write test.
- Missing-extension rendering was checked separately without the real SNMP extension.
- `/config/local.php` and `/src/tcp-objects.php` return 404.

## Browser checks

- Navigation between System and TCP updates the URL and active navigation.
- Manual refresh changes the timestamp and updates counters.
- Auto-refresh at 10 seconds adds actual observed samples; it was returned to off after testing.
- Traffic filter shows five matching TCP objects; search with no matches shows a clear empty state; clearing restores the rows.
- Dark and light themes render correctly.
- Desktop and 390-pixel mobile layouts were inspected. A table-related page overflow was fixed; the table itself scrolls within its container.
- System's Edit value disclosure, saving state, verified feedback, and updated value were checked through an actual browser submission. The temporary value was then restored.
- The history chart starts with actual observations and gains points on successful refreshes.

## Limits

Denied agent writes and readback exceptions are simulated; live agent permissions were not weakened for testing. The exact duration of a physically unreachable agent is not benchmarked. Accessibility was checked through semantics, focus styles, reduced-motion support, and visible layout; no claim of formal accessibility certification is made. The second student's machine has not been configured or tested here. Part 2 cryptographic workflows are not implemented.
