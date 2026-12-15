<?php
include_once(dirname(__FILE__) . "/../../cabecera.php");
include_once(dirname(__FILE__) . "/../../scripts/datos/usuarios_comun.php");
exigirPermisos($acceso, [2]);
//controlador
$barraUbi = [
    ["TEXTO" => "Inicio", "LINK" => "/index.php"],
    ["TEXTO" => "Usuarios", "LINK" => "/aplicacion/usuarios/index.php"],
    ["TEXTO" => "Ver", "LINK" => ""]
];

[$cod, $fila] = usuarioDeGet();
$roles = $acl->dameRoles();
$codAcl = $acl->getCodUsuario($fila["nick"]);

$datos = array_merge(datosVacios(), $fila);
$datos["fecha"] = fechaDeBD($fila["fecha_nacimiento"]);
$datos["role"] = $codAcl === false ? "" : $acl->getUsuarioRole($codAcl);
$puedeEditar = $acceso->puedePermiso(3);

inicioCabecera("VER USUARIO");
cabecera();
finCabecera();
inicioCuerpo("Ver usuario", $barraUbi);
cuerpo($datos, $roles, $cod, $puedeEditar);
finCuerpo();

// **********************************************************

//vista
function cabecera() {}

//vista
function cuerpo($datos, $roles, $cod, $puedeEditar)
{
    echo "<div id='documento'><h2>Datos del usuario</h2>";
    if ($datos["borrado"]) echo "<p><strong>Usuario borrado</strong></p>";
    mostrarFormUsuario($datos, [], $roles, "ver");
    if ($puedeEditar) {
        echo "<p><a href='modificarUsuario.php?cod=$cod'>Modificar</a> | <a href='borrarUsuario.php?cod=$cod'>Borrar</a></p>";
    }
    echo "<p><a href='index.php'>Volver al listado</a></p></div>";
}
