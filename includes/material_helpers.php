<?php
// material_helpers.php: small functions used by the study materials pages.
// Login, admin check, CSRF and e() come from the group's auth.php.

require_once __DIR__ . '/auth.php';

// Go to another page and stop this one.
function go_to(string $page): void
{
    header('Location: ' . $page);
    exit;
}

// Read one text value from $_GET or $_POST. Missing value = empty text.
function input(array $source, string $name): string
{
    $value = $source[$name] ?? '';
    return is_string($value) ? trim($value) : '';
}

// The hidden CSRF field every POST form needs (token made by auth.php).
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

// One-time messages: saved before a redirect, shown once on the next page.
function set_message(string $type, string $text): void
{
    $_SESSION['message'] = ['type' => $type, 'text' => $text];
}

function show_message(): void
{
    if (isset($_SESSION['message'])) {
        $message = $_SESSION['message'];
        unset($_SESSION['message']);
        echo '<div class="alert alert-' . e($message['type']) . '" role="status">' . e($message['text']) . '</div>';
    }
}
