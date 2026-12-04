<?php
include_once(dirname(__FILE__) . "/../../cabecera.php");
include(RUTABASE."/aplicacion/config/acceso_bd.php");
//controlador
$barra=[
    [
        "TEXTO"=>"inicio",
        "ENLACE"=>"/index.php"
    ],
    [
        "TEXTO"=>"index usuarios"
    ]
];

/* Conexión a la base de datos */
$bd = mysqli_connect($serv, $user, $pass, $basedatos);

if($bd->connect_errno)
{
    paginaError("No se ha podido establecer conexión con la base de datos");
    exit();
}

$bd->set_charset("utf8");

$sentSelect = "cod_usuario, nick, nombre, nif, direccion, poblacion, provincia, cp, fecha_nacimiento, borrado, foto";
$sentFrom = "usuarios";
$sentWhere = "";
$sentOrder = ""; 

$sentencia= "SELECT $sentSelect ".
            "FROM $sentFrom ";

if($sentWhere)
{
    $sentencia .= "WHERE $sentWhere";
}

if($sentOrder)
{
    $sentencia .= "ORDER BY $sentOrder";
}

/* Ejecuto la consulta en la base de datos */
$consulta = mysqli_query($bd, $sentencia);

$filas = [];

/* Añado al array $filas cada tupla recibida, más enlaces de visualización, modificación y borrado */
while($fila = $consulta->fetch_assoc())
{
    $fila["enlace"]="<a href=\aplicacion/pruebas/prue_bd_abrir.php?id={$fila["cod_usuario"]}>".
                    "<img src='/imagenes/24x24/ver.png' alt='ver' />".
                    "</a>".
                    "<a href=\aplicacion/pruebas/prue_bd_modificar.php?id={$fila["cod_usuario"]}>".
                    "<img src='/imagenes/24x24/modificar.png' alt='ver' />".
                    "</a>".
                    "<a href=\aplicacion/pruebas/prue_bd_modificar.php?id={$fila["cod_usuario"]}>".
                    "<img src='/imagenes/24x24/borrar.png' alt='ver' />".
                    "</a>";

    $filas[] = $fila;
}

//dibuja la plantilla de la vista
inicioCabecera("usuarios");
cabecera();
finCabecera();
inicioCuerpo("USUARIOS", $barra);
cuerpo($filas);  //llamo a la vista
finCuerpo();
// **********************************************************

//vista
function cabecera() 
{
    ?>
    <!--Esto va en el head-->
    <?php
}

//vista
function cuerpo(array $filas)
{
?>
    <table class="tabla">
        <thead>
            <tr>
                <th>Nick</th>
                <th>Nombre</th>
                <th>Nif</th>
                <th>Dirección</th>
                <th>Población</th>
                <th>Provincia</th>
                <th>Cod-Postal</th>
                <th>Nacimiento</th>
                <th>Borrado</th>
                <th>Foto</th>
                <th>ACCIONES</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($filas as $f): ?>
                <tr>
                    <td><?= $f["nick"] ?></td>
                    <td><?= $f["nombre"] ?></td>
                    <td><?= $f["nif"] ?></td>
                    <td><?= $f["direccion"] ?></td>
                    <td><?= $f["poblacion"] ?></td>
                    <td><?= $f["provincia"] ?></td>
                    <td><?= $f["cp"] ?></td>
                    <td><?= $f["fecha_nacimiento"] ?></td>
                    <td><?= $f["borrado"] ?></td>
                    <td><?= $f["foto"] ?></td>
                    <td><?= $f["enlace"] ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php
}

