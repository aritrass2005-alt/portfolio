<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function require_role(string $role): void
{
    if (!isset($_SESSION['role']) || $_SESSION['role'] !== $role) {
        header('Location: login.php');
        exit();
    }
}
