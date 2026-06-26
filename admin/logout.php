<?php
require_once __DIR__ . '/../includes/functions.php';
iniciarSesion();
$_SESSION = [];
session_destroy();
redirigir('login.php');
