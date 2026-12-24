<?php

/**
 * Small view/helper utilities shared across pages.
 */

declare(strict_types=1);

/*
 * Harden session cookies before any page starts its session. This file is
 * always required before session_start(), so keeping the policy here applies
 * it everywhere: cookies are HTTP-only, scoped with SameSite=Lax, and only
 * server-issued session IDs are accepted.
 */
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    ini_set('session.use_strict_mode', '1');
}

/**
 * Escape a value for safe output inside HTML.
 * Guards against XSS when echoing database or user-supplied content.
 */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/**
 * Token that ties a form submission to the visitor's session.
 */
function csrf_token(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

/**
 * Call right after session_start(): rejects POSTs without a valid token.
 */
function csrf_check(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        return;
    }
    $sent = $_POST['csrf'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(403);
        exit('Your form expired. Go back, reload the page and try again.');
    }
}

/**
 * An ID from the submitted form, or 0 (which matches nothing) if it is not a whole number.
 */
function post_id(string $key): int
{
    return (int) filter_var($_POST[$key] ?? null, FILTER_VALIDATE_INT);
}

/**
 * Take a pet out of its shelter and free exactly the seat it was using.
 */
function release_from_shelter(PDO $pdo, int $petId): bool
{
    $pdo->beginTransaction();
    $stmt = $pdo->prepare('SELECT Listing_id FROM shelters WHERE Pet_id = ? FOR UPDATE');
    $stmt->execute([$petId]);
    $listingId = $stmt->fetchColumn();

    if ($listingId === false) {
        $pdo->rollBack();
        return false;
    }
    $pdo->prepare('DELETE FROM shelters WHERE Pet_id = ? AND Listing_id = ?')->execute([$petId, $listingId]);
    $pdo->prepare('UPDATE petshelter SET ShelterSeat = ShelterSeat + 1 WHERE Listing_id = ?')->execute([$listingId]);
    $pdo->commit();
    return true;
}

/**
 * Send an HTTP redirect and stop execution.
 */
function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}
