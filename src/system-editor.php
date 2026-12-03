<?php

// Read text without the library's STRING prefix or presentation quotes.
function readSystemText(array $config, string $oid): string|false
{
    $previousMode = snmp_get_valueretrieval();
    try {
        snmp_set_valueretrieval(SNMP_VALUE_PLAIN);
        return @snmp2_get($config['host'], $config['community'], $oid, $config['timeout'], $config['retries']);
    } finally {
        snmp_set_valueretrieval($previousMode);
    }
}

function updateSystemField(array $objects, array $config, array $post, string $token): array
{
    $failure = ['type' => 'failure', 'message' => '', 'field' => null, 'draft' => ''];
    if (!isset($post['csrf']) || !is_string($post['csrf']) || !hash_equals($token, $post['csrf'])) {
        return array_replace($failure, ['message' => 'The form expired or could not be verified. Refresh the page and try again.']);
    }
    $field = $post['field'] ?? null;
    if (!is_string($field) || !isset($objects[$field]) || !($objects[$field]['editable'] ?? false)) {
        return array_replace($failure, ['message' => 'Only system contact, name, and location can be edited.']);
    }
    $value = $post['value'] ?? null;
    if (!is_string($value)) {
        return array_replace($failure, ['message' => 'Enter a text value.', 'field' => $field]);
    }
    $failure['field'] = $field;
    $failure['draft'] = substr($value, 0, 255);
    // These MIB-II DisplayString fields use printable ASCII in this UI.
    if (strlen($value) > 255 || preg_match('/[^\x20-\x7E]/', $value)) {
        return array_replace($failure, ['message' => 'Use up to 255 printable ASCII characters. Empty text clears the field.']);
    }
    if (!function_exists('snmp2_set')) {
        return array_replace($failure, ['message' => 'SNMP writing is unavailable in this PHP runtime.']);
    }
    $accepted = false;
    try {
        // OID and type come from server-owned metadata, never from the form.
        $accepted = @snmp2_set($config['host'], $config['community'], $objects[$field]['oid'], 's', $value, $config['timeout'], $config['retries']);
        if (!$accepted) {
            return array_replace($failure, ['message' => 'The SET request failed or was not acknowledged. Check write permissions and the current value before retrying.']);
        }
        $actual = readSystemText($config, $objects[$field]['oid']);
        if ($actual === false || $actual !== $value) {
            return array_replace($failure, ['type' => 'partial', 'message' => 'The agent accepted SET, but the new value could not be confirmed. Check the displayed value before retrying.']);
        }
        return ['type' => 'success', 'message' => $objects[$field]['label'] . ' saved and verified by a new GET.', 'field' => $field, 'draft' => ''];
    } catch (Throwable $exception) {
        return array_replace($failure, ['type' => $accepted ? 'partial' : 'failure', 'message' => 'The update could not be confirmed. Refresh and check the current value before retrying.']);
    }
}
