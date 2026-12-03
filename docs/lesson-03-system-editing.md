# Lesson 3: Object definitions, foreach, and verified updates

## 1. Understand the metadata array

`src/system-objects.php` returns an associative array of six entries. The key identifies the object; the nested array describes it:

```php
'sysName' => [
    'editable' => true,
    'label' => 'System name',
    'oid' => '1.3.6.1.2.1.1.5.0',
    'help' => 'The administratively assigned name of the system.',
],
```

`=>` connects a key to its value. Square brackets create arrays, and commas separate entries. The file contains metadata, not current device values or credentials. `return` passes this array to the file that uses `require`.

`index.php` loads it into `$objects`. For example, `$objects['sysName']['oid']` selects the name object's OID. `$objects['sysName']['label']` selects its display title.

Only contact, name, and location have `editable => true`. For other objects, `$object['editable'] ?? false` supplies false when the key is absent. The same metadata decides whether to show a form and whether the server will accept an update.

## 2. Understand the read loop

```php
foreach ($objects as $name => $object) {
    // Read $object['oid'] and store the response under $name.
}
```

`foreach` visits every entry without requiring a numeric counter. `$name` is its key and `$object` is its nested definition.

| Iteration | `$name` | `$object['oid']` |
| --- | --- | --- |
| 1 | sysDescr | 1.3.6.1.2.1.1.1.0 |
| 2 | sysObjectID | 1.3.6.1.2.1.1.2.0 |
| 3 | sysUpTime | 1.3.6.1.2.1.1.3.0 |
| 4 | sysContact | 1.3.6.1.2.1.1.4.0 |
| 5 | sysName | 1.3.6.1.2.1.1.5.0 |
| 6 | sysLocation | 1.3.6.1.2.1.1.6.0 |

For each entry, `snmp2_get()` makes a real request. `$readings[$name]` saves either `['value' => $response, 'error' => null]` or a field error. A `continue` moves directly to the next entry after a failure. `$successfulReads++` adds one after a successful read.

The second foreach is in the HTML template. It visits the same definitions, selects `$readings[$name]`, and prints the corresponding card. The first loop collects data; the second renders it. Labels and OIDs come from one definition rather than six copied code blocks.

## 3. Separate browser requests from SNMP operations

| Operation | Browser to PHP | PHP to agent |
| --- | --- | --- |
| View or refresh | HTTP GET | Six SNMP GETs |
| Save one field | HTTP POST | One SNMP SET and one verification GET |
| Show the result after saving | HTTP GET after a 303 redirect | Six SNMP GETs |

HTTP GET and SNMP GET are different operations. POST alone does not write the agent; PHP must validate it and call `snmp2_set()`.

## 4. Form data and server validation

Each editable card displays the current agent response above a **New system ...** input. The input starts empty intentionally; it is a replacement value, not the raw formatted SNMP response. An empty submission clears the field.

Each form submits three named values:

- `field`: the object name, such as sysName.
- `value`: the requested new text.
- `csrf`: a random token linked to the browser session.

The server checks the token with `hash_equals()`, checks that the field exists and is editable, and checks the value's type and content. The OID and SNMP data type are selected by the server, never accepted from the browser. Editing a hidden input cannot enable writes to sysDescr or another OID.

This UI accepts zero to 255 printable ASCII characters, matching its single-line DisplayString use. Newlines, control characters, non-ASCII input, arrays, and overlong text are rejected. Browser `maxlength` improves input behavior, but the server independently enforces the limit. No trimming is performed; spaces are part of the submitted value.

## 5. SET and verification

`src/system-editor.php` owns the update operation:

```php
snmp2_set($host, $community, $oid, 's', $value, $timeout, $retries);
```

The `s` type explicitly identifies a string. A successful SET acknowledgement is followed by a GET of that same OID. `readSystemText()` temporarily selects `SNMP_VALUE_PLAIN`, which returns the actual text without presentation type prefixes or quotes. This avoids comparing the user input with formatted text such as `STRING: "..."`.

The helper restores the previous retrieval mode in `finally`, even if GET throws. The six displayed cards therefore keep their original library formatting.

| Outcome | Message category |
| --- | --- |
| SET acknowledged and exact value read back | Success |
| SET denied or not acknowledged | Failure; inspect current value before retrying |
| SET acknowledged but readback fails or differs | Unconfirmed update |

An unacknowledged SET may still have reached the agent. The UI does not claim a rollback or automatically retry; the user should inspect the current value. There is no multi-field transaction: each form changes one object.

## 6. Sessions and redirect behavior

`session_start()` associates the browser with server-side state through a cookie. The cookie is HttpOnly and SameSite Strict. The random CSRF token is stored in `$_SESSION` and sent in a hidden field. It is not the SNMP community and does not replace agent access control or user authentication.

After processing a POST, the page stores feedback and any rejected draft in the session, rotates the token, and returns HTTP 303 to `/`. The following GET consumes the feedback and displays current readings. This Post/Redirect/Get pattern prevents ordinary refresh from repeating the SET request. A form open in an older tab may need refreshing after another save because its token has expired.

The application remains a loopback lab tool, not an authenticated multi-user administration service.

## 7. User experience

Only writable objects have labeled inputs and Save buttons. Hints explain the character limit and clearing behavior. JavaScript disables the submitted button and announces saving while the server handles the request. Forms also work without JavaScript.

Success, failure, and unconfirmed results appear above the System cards. Values and drafts are HTML-escaped. The community remains in ignored local configuration and is not put into the form or response.

## 8. Verification performed

Live HTTP checks on the local Windows agent:

- Exactly three edit forms are rendered.
- A bad CSRF token, a readonly target, and a 256-character value are rejected.
- Contact, name, and location each accept a temporary value through HTTP POST and pass exact GET readback.
- The original values were captured locally before testing, restored afterward, and verified. No temporary test values remain on the agent.

Isolated checks run without the SNMP extension:

```powershell
.\tools\php\php.exe -n tests/system-editor.php
```

Fake SNMP functions ensure these checks cannot contact the real agent. Cases include malformed tokens and targets, arrays instead of text, length boundaries, empty and quoted values, denied SET, mismatched GET, and a GET exception. Invalid requests never reach SET, and retrieval mode is restored after failures.

The denied-write and readback-error cases are simulated; live agent permissions were not modified. These checks complement the successful live write/readback tests.

References: [PHP snmp2_set](https://www.php.net/manual/en/function.snmp2-set.php), [PHP value retrieval modes](https://www.php.net/manual/en/function.snmp-set-valueretrieval.php), [MIB-II definitions](https://www.rfc-editor.org/rfc/rfc1213.html).
