<?php
include_once(dirname(__FILE__) . "/../../cabecera.php");
include_once(dirname(__FILE__) . "/../../scripts/datos/usuarios_comun.php");
exigirPermisos($acceso, [2, 3]);
//controlador
$barraUbi = [
    ["TEXTO" => "Inicio", "LINK" => "/index.php"],
    ["TEXTO" => "Usuarios", "LINK" => "/aplicacion/usuarios/index.php"],
    ["TEXTO" => "Borrar", "LINK" => ""]
];

[$cod, $fila] = usuarioDeGet();
$roles = $acl->dameRoles();
$codAcl = $acl->getCodUsuario($fila["nick"]);
$error = "";

$datos = array_merge(datosVacios(), $fila);
$datos["fecha"] = fechaDeBD($fila["fecha_nacimiento"]);
$datos["role"] = $codAcl === false ? "" : $acl->getUsuarioRole($codAcl);

if (isset($_POST["confirmar"])) {
    if ($fila["nick"] === $acceso->getNick()) {
        $error = "No puede borrarse a sí mismo";
    } elseif (UsuariosBD::borrar($cod)) {
        if ($codAcl !== false) $acl->setBorrado($codAcl, true);   // también en la ACL
        header("Location: index.php");
        exit;
    } else {
        $error = "No se pudo borrar el usuario";
    }
}

inicioCabecera("BORRAR USUARIO");
cabecera();
finCabecera();
inicioCuerpo("Borrar usuario", $barraUbi);
cuerpo($datos, $roles, $cod, $error);
finCuerpo();

// **********************************************************

//vista
function cabecera() {}

//vista
function cuerpo($datos, $roles, $cod, $error)
{
    echo "<div id='documento'><h2>Borrar usuario</h2>";
    mostrarFormUsuario($datos, [], $roles, "ver");
    echo "<p><strong>¿Seguro que desea borrar este usuario?</strong></p>";
    if ($error !== "") echo "<p style='color:#b00020'>" . uEsc($error) . "</p>";
    echo "<form method='post' action='" . uEsc($_SERVER["PHP_SELF"] . "?cod=$cod") . "'>";
    echo "<input type='submit' name='confirmar' value='Confirmar borrado'></form>";
    echo "<p><a href='index.php'>Volver al listado</a> | <a href='verUsuario.php?cod=$cod'>Cancelar</a></p></div>";
}