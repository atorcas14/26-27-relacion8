<?php
// aplicacion/config/crearRoles.php (ejecutar una vez y borrar)
include_once(dirname(__FILE__) . "/../../cabecera.php");

$acl->anadirRole("normales", [1 => true]);
$acl->anadirRole("administradores", [1 => true, 2 => true, 3 => true]);
$acl->anadirUsuario("Profesor", "profesor", "profe1234", $acl->getCodRole("administradores"));

echo "Roles: " . htmlspecialchars(implode(", ", $acl->dameRoles())) . "<br>";
echo "Usuarios: " . htmlspecialchars(implode(", ", $acl->dameUsuarios()));