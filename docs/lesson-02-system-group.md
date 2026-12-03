# Lesson 2: Read the six System group objects

This lesson describes the read-only increment. [Lesson 3](lesson-03-system-editing.md) extends it with verified editing; its forms are present in the current page.

## What changed

The web page now reads all six System scalars requested by the assignment. System Services (`sysServices`, suffix 7) is deliberately excluded. This increment is read-only: the three editable fields will be implemented separately.

## Objects and meanings

All instance OIDs begin with `1.3.6.1.2.1.1`:

| Object | Suffix | Meaning |
| --- | --- | --- |
| `sysDescr` | `.1.0` | Hardware/software description |
| `sysObjectID` | `.2.0` | Vendor identification of the management subsystem |
| `sysUpTime` | `.3.0` | Time since initialization of the network management subsystem |
| `sysContact` | `.4.0` | Contact information for the responsible person |
| `sysName` | `.5.0` | Administratively assigned system name |
| `sysLocation` | `.6.0` | Configured physical location |

The `.0` identifies the scalar instance. `sysUpTime` uses TimeTicks (hundredths of a second) and is not necessarily time since Windows boot. Definitions and access semantics are specified in [RFC 1213, System group](https://www.rfc-editor.org/rfc/rfc1213.html#section-6).

Responses are displayed as returned by PHP's SNMP library, including type information when supplied. An empty contact or location is a valid successful result, not evidence of a failed request. No default personal values are invented.

## Step 1: Describe the objects once

`src/system-objects.php` returns an associative array. Its key is the object name; each value contains `label`, `oid`, and `help`.

```php
'sysName' => [
    'label' => 'System name',
    'oid' => '1.3.6.1.2.1.1.5.0',
    'help' => 'The administratively assigned name of the system.',
],
```

This file defines metadata, not network behavior or credentials. `index.php` loads it with `require`. The same array controls the request list and display cards, reducing the chance of a label/OID mismatch.

## Step 2: Loop over the definitions

```php
foreach ($objects as $name => $object) {
    // Send a GET using $object['oid']; store the result under $name.
}
```

`foreach` executes its body once per entry. `$name` becomes `sysDescr`, then `sysObjectID`, and so on. `$object` holds that entry's label, OID, and explanation.

The page sends six separate, sequential `snmp2_get()` calls. This preserves the simple operation already understood from the first lesson. It is not a single batched request, so an unreachable agent can make refresh slower as each read consumes its timeout/retries.

## Step 3: Keep independent results

Each entry in `$readings` contains `value` and `error`:

```php
$readings[$name] = ['value' => $response, 'error' => null];
```

When a call returns false, reports an unavailable object, or throws, that entry receives an error. `continue` skips the successful-result code for a failed entry and moves to the next object. A local exception handler prevents one failed read from discarding the others.

`$successfulReads++` increments the success count. The status badge distinguishes:

- Six successful reads: all reads successful.
- One to five successful reads: partial response.
- Zero successful reads: read failed.

Setup failures, such as a missing configuration file or unavailable function, still produce one page-level error before the GET loop starts.

## Step 4: Render a card for each object

The HTML template uses another `foreach` over the definitions. It obtains the matching result through `$readings[$name]`, then renders the label, object name, OID, help text, and either the returned value or field error.

All dynamic text still passes through `escape()`. The description spans both desktop columns because it is generally longer. Other fields use a two-column grid that collapses to one column on small screens.

The refresh form now says **Refresh system** and reads all six objects again. The duration covers the entire group attempt, not one packet's network latency. The explanatory flow is a static description, not live packet tracing.

## Verification

- PHP syntax checks passed for the page and metadata file.
- A live HTTP request returned 200, six cards, and `6 / 6 objects read`.
- System Services was absent from the requested/rendered OIDs.
- Browser refresh updated both the timestamp and management uptime.
- The narrow browser viewport showed no horizontal overflow.
- Temporary PHP fixtures simulated a single failed field and all failed fields; counts and per-field errors were correct.
- An HTML-like fixture value was escaped rather than rendered as a script.
- Running without the SNMP extension preserved the page-level error message.

The fixtures exercise rendering and result handling without changing the live agent or its community. They do not prove live timeout behavior. No SET operation or personal setting was changed.

## Next increment

Add validated POST forms for contact, name, and location, protect form submissions, issue SNMP SET, then GET the changed object to verify the result. This needs its own explanation and live write/readback checks.
