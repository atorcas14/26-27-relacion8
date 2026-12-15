<?php
include_once(dirname(__FILE__) . "/../../cabecera.php");
if (!function_exists('cargarEnv')) {
    function cargarEnv(string $ruta): void
    {
        if (!is_file($ruta)) return;
        foreach (file($ruta, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $linea) {
            $linea = trim($linea);
            if ($linea === "" || $linea[0] === "#" || !str_contains($linea, "=")) continue;
            [$clave, $valor] = explode("=", $linea, 2);
            $clave = trim($clave);
            $valor = trim($valor, " \t\"'");
            if (getenv($clave) === false) {
                putenv("$clave=$valor");
                $_ENV[$clave] = $valor;
            }
        }
    }
}

cargarEnv(dirname(__FILE__) . "/../../.env");

$servidor   = getenv("MYSQL_SERVIDOR") ?: "localhost";
$usuario    = getenv("MYSQL_USER") ?: "";
$contrasena = getenv("MYSQL_PASSWORD") ?: "";
$baseDatos  = getenv("MYSQL_DATABASE") ?: "practica9";