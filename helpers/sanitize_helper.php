<?php
// XSS sanitization helpers. Include this in any file that outputs user data to HTML.
// Usage: echo h($userInput);
// Short alias for htmlspecialchars. Use wherever user data is echoed into HTML.
function h($value): string {
    if (is_null($value)) return '';
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

// Sanitize all string values in an array (e.g. before passing to a view).
function sanitizeArray(array $data): array {
    return array_map(function($value) {
        return is_string($value) ? h($value) : $value;
    }, $data);
}

// Returns a JSON-safe string safe for use in inline JS.
function hJson($value): string {
    return json_encode($value, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
}
?>
