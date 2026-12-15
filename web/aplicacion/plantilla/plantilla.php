<?php

function paginaError($mensaje)
{
  header("HTTP/1.0 404 $mensaje");
  inicioCabecera("PRACTICA");
  finCabecera();
  inicioCuerpo("ERROR");
  echo "<br />\n";
  echo $mensaje;
  echo "<br />\n";
  echo "<br />\n";  echo "<br />\n";
  echo "<a href='/index.php'>Ir a la pagina principal</a>\n";
  
  finCuerpo();  
}

function inicioCabecera($titulo)
{
?>
<!DOCTYPE html>
<html lang="es">
    <head>
        <meta charset="utf-8">

        <!-- Always force latest IE rendering engine (even in intranet) & Chrome Frame
        Remove this if you use the .htaccess -->
            <meta http-equiv="X-UA-Compatible"  content="IE=edge,chrome=1">

        <title><?php echo $titulo ?></title>
        <meta name="description" content="">
        <meta name="author" content="Administrador">

        <meta name="viewport" content="width=device-width; initial-scale=1.0">

        <!-- Replace favicon.ico & apple-touch-icon.png in the root of your domain and delete these references -->
        <link rel="shortcut icon" href="/favicon.ico">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">
        
        <link rel="stylesheet" type="text/css" href="/estilos/base.css">
<?php
}

function finCabecera()
{
?>
    </head>
<?php   
    estiloPersonalizado();
}

function inicioCuerpo(string $cabecera, array $barraUbi=[])
{
    global $acceso;

?>
    <body>
        <div id="documento">
        
            <header>
                <a href="../../index.php"><img src="../../imagenes/logo.png" id="img1"></a>
                <h1 id="titulo"><?php echo $cabecera;?></h1>
            </header>
            
            <div id="barraLogin">
                
            </div>
            <div id="barraMenu">
                <ul>
                    
                    
                    <!-- // if (isset($GLOBALS['ubicacion'])) {
                    //     mostrarBarraUbicacion($GLOBALS['ubicacion']);
                    // } -->
                    <li><a href="/index.php">Inicio</a></li>
                    <li><a href="/aplicacion/pruebas/index.php">Ejemplos Basicos</a></li>
                    
                </ul> 
                <a href="/aplicacion/personalizar/index.php" class="mi-boton">Relacion 8</a><br>
                <a href="/aplicacion/relacion9/index.php" class="mi-boton">Relacion 9</a><br>
                
            </div>

            <div id="barraUbicacion"><?php
                    if ($barraUbi)
                        {
                            foreach ($barraUbi as $elemento) 
                                {
                                    if (isset($elemento["TEXTO"]) && isset($elemento["LINK"]))
                                    {
                                        if ($elemento["LINK"])
                                              echo " <a href=\"{$elemento["LINK"]}\" >";
                                        
                                        echo $elemento["TEXTO"];

                                        if ($elemento["LINK"])
                                              echo " </a>";
                                        echo " >> ";
                                    }
                                }
                        }
                ?>
            </div>
            <?php
            if ($acceso->hayUsuario()) {
                echo "Usuario: " . htmlspecialchars($acceso->getNombre());
                echo " <a href='/aplicacion/acceso/loggout.php'>Cerrar sesión</a>";
                echo " <a href='/aplicacion/personalizar/index.php'>Personalizar</a>";
                echo " <a href='/aplicacion/texto/verTextos.php'>Textos</a>";
                if ($acceso->puedePermiso(1)) {
                    echo " <a href='/aplicacion/personalizar/personalizar.php'>Configurar colores</a>";
                }
            } else {
                echo "<a href='/aplicacion/acceso/login.php'>Iniciar sesión</a>";
            }
            ?>
            <div>
<?php   
}

function finCuerpo()
{
?>
                <br />
                <br />
            </div>
            <footer>
                <hr width="90%"  />  
                <div>
                    &copy; Copyright  by Alberto
                </div>
            </footer>
        </div>
    </body>
</html>
<?php
}
/**
 * Funcion que nos permite mostrar la barra de ubicacion 
 *
 * @param array $ubicacion
 * @return void
 */
 function mostrarBarraUbicacion(array $ubicacion)
    {
        echo "<nav class='barraModdle'>";
        $total = count($ubicacion);
        $contador = 0;

        foreach ($ubicacion as $nombre => $url) {
            $contador++;
            if ($contador < $total) {
                echo "<a href='{$url}'>{$nombre}</a> &raquo; ";
            } else {
                echo "<span>{$nombre}</span>";
            }
        }

        echo "</nav><br>";
    }