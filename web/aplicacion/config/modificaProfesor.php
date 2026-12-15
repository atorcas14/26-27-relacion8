<?php
include_once(dirname(__FILE__) . "/../../cabecera.php");

// Roles (si ya existen, devuelve false y no duplica)
$acl->anadirRole("normales", [1 => true]);
$acl->anadirRole("administradores", [1 => true, 2 => true, 3 => true]);
$rol = $acl->getCodRole("administradores");

$cod = $acl->getCodUsuario("profesor");
if ($cod === false) {
    $ok = $acl->anadirUsuario("Profesor", "profesor", "profe1234", $rol);
    echo "Usuario creado: " . var_export($ok, true) . "<br>";
} else {
    $acl->setContrasenia($cod, "profe1234");
    $acl->setUsuarioRole($cod, $rol);
    $acl->setBorrado($cod, false);
    echo "Usuario existente actualizado<br>";
}

echo "esValido: " . var_export($acl->esValido("profesor", "profe1234"), true) . "<br>";
echo "Permisos: " . htmlspecialchars(json_encode($acl->getPermisos($acl->getCodUsuario("profesor"))));