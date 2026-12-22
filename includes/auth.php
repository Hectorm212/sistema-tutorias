<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/** Exige que haya una sesión iniciada; si no, redirige al login. */
function exigirLogin(): void {
    if (empty($_SESSION['usuario_id'])) {
        header('Location: /login.php');
        exit;
    }
}

/** Exige que el usuario tenga uno de los roles permitidos. */
function exigirRol(array $rolesPermitidos): void {
    exigirLogin();
    if (!in_array($_SESSION['usuario_rol'], $rolesPermitidos, true)) {
        http_response_code(403);
        die('No tienes permiso para acceder a este módulo.');
    }
}

function usuarioActual(): array {
    return [
        'id'     => $_SESSION['usuario_id'] ?? null,
        'nombre' => $_SESSION['usuario_nombre'] ?? null,
        'rol'    => $_SESSION['usuario_rol'] ?? null,
    ];
}

function esAdministrador(): bool { return ($_SESSION['usuario_rol'] ?? '') === 'administrador'; }
function esCoordinador(): bool   { return ($_SESSION['usuario_rol'] ?? '') === 'coordinador'; }
function esTutor(): bool         { return ($_SESSION['usuario_rol'] ?? '') === 'tutor'; }

/** Token CSRF simple para formularios. */
function csrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}
function csrfValido(string $token): bool {
    return !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}
