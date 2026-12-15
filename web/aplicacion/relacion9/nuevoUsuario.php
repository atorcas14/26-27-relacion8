<?php
include_once(dirname(__FILE__) . "/../../cabecera.php");
include_once(dirname(__FILE__) . "/../../scripts/datos/usuarios_comun.php");
exigirPermisos($acceso, [2, 3]);
//controlador
$barraUbi = [
    ["TEXTO" => "Inicio", "LINK" => "/index.php"],
    ["TEXTO" => "Usuarios", "LINK" => "/aplicacion/usuarios/index.php"],
    ["TEXTO" => "Nuevo", "LINK" => ""]
];

$roles = $acl->dameRoles();
$datos = datosVacios();
$errores = [];

if (isset($_POST["guardar"])) {
    [$datos, $errores] = recogerUsuario(true, $roles, $acl);

    if (!$errores) {
        $errFoto = null;
        $foto = procesarFoto($errFoto);
        if ($foto === null) {
            $errores["foto"][] = $errFoto;
        } else {
            $datos["foto"] = $foto;
            $datos["fecha_bd"] = $datos["fecha"] === "" ? null : fechaABD($datos["fecha"]);

            // 1) Se inserta en la tabla usuarios
            $cod = UsuariosBD::insertar($datos);
            if ($cod === false) {
                $errores["nick"][] = "No se pudo guardar el usuario en la base de datos";
            } else {
                // 2) Se inserta en la ACL (nick, nombre, contraseña y role)
                if (!$acl->anadirUsuario($datos["nombre"], $datos["nick"], uPost("contrasena"), (int)$datos["role"])) {
                    UsuariosBD::borrar($cod);   // borrado lógico: no se deja un usuario activo sin ACL
                    $errores["nick"][] = "No se pudo crear el usuario en la ACL";
                } else {
                    header("Location: verUsuario.php?cod=$cod");
                    exit;
                }
            }
        }
    }
}

inicioCabecera("NUEVO USUARIO");
cabecera();
finCabecera();
inicioCuerpo("Nuevo usuario", $barraUbi);
cuerpo($datos, $errores, $roles);
finCuerpo();

// **********************************************************

//vista
function cabecera() {}

//vista
function cuerpo($datos, $errores, $roles)
{
    echo "<div id='documento'><h2>Nuevo usuario</h2>";
    mostrarFormUsuario($datos, $errores, $roles, "nuevo", $_SERVER["PHP_SELF"]);
    echo "<p><a href='index.php'>Volver al listado</a></p></div>";
}
