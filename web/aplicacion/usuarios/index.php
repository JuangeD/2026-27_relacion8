<?php
include_once(dirname(__FILE__)."/../../cabecera.php");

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

/* Control de acceso: usuario validado con permiso 2 */
if(!$acceso->hayUsuario())
{
    $_SESSION["request"] = $_SERVER["REQUEST_URI"];
    header("Location: /aplicacion/acceso/login.php");
    exit;
}

if(!$acceso->puedePermiso(2))
{
    paginaError("No tienes permisos para ver la tabla de administración de usuarios");
    exit;
}

// Para añadir, modificar o borrar hace falta además el permiso 3
$puedeEditar = $acceso->puedePermiso(3);

/* Conexión a la base de datos */
$bd = new mysqli($serv, $user, $pass, $basedatos);

if($bd->connect_errno)
{
    paginaError("No se ha podido establecer conexión con la base de datos");
    exit;
}

$bd->set_charset("utf8");

/* Filtros y ordenación (se envían por GET) */
// Columnas por las que se permite ordenar
$ordenesPermitidos = [
    "nick"             => "Nick",
    "nombre"           => "Nombre",
    "provincia"        => "Provincia",
    "fecha_nacimiento" => "Fecha de nacimiento"
];

$filtros = [
    "nick"      => "",
    "provincia" => "",
    "borrado"   => "",
    "orden"     => "nick",
    "sentido"   => "ASC"
];

if(isset($_GET["filtrar"]))
{
    foreach($filtros as $campo => $valor)
    {
        if(isset($_GET[$campo]))
            $filtros[$campo] = mb_trim($_GET[$campo]);
    }

    // Solo se aceptan valores de las listas permitidas
    if(!array_key_exists($filtros["orden"], $ordenesPermitidos))
        $filtros["orden"] = "nick";

    if($filtros["sentido"] !== "ASC" && $filtros["sentido"] !== "DESC")
        $filtros["sentido"] = "ASC";

    if($filtros["borrado"] !== "0" && $filtros["borrado"] !== "1")
        $filtros["borrado"] = "";
}

/* Construyo la sentencia SQL: los textos se escapan y los números se convierten */
$condiciones = [];

if($filtros["nick"] !== "")
    $condiciones[] = "nick LIKE '%". $bd->escape_string($filtros["nick"]) ."%'";

if($filtros["provincia"] !== "")
    $condiciones[] = "provincia LIKE '%". $bd->escape_string($filtros["provincia"]) ."%'";

if($filtros["borrado"] !== "")
    $condiciones[] = "borrado = ". intval($filtros["borrado"]);

$sentSelect = "cod_usuario, nick, nombre, nif, direccion, poblacion, provincia, cp, fecha_nacimiento, borrado, foto";
$sentFrom = "usuarios";
$sentWhere = implode(" AND ", $condiciones);
$sentOrder = $filtros["orden"] ." ". $filtros["sentido"]; // ya validados contra la lista

$sentencia = "SELECT $sentSelect FROM $sentFrom";

if($sentWhere !== "")
    $sentencia .= " WHERE $sentWhere";

$sentencia .= " ORDER BY $sentOrder";

/* Ejecuto la consulta en la base de datos */
$consulta = $bd->query($sentencia);

if(!$consulta)
{
    paginaError("Se ha producido un error al consultar los usuarios");
    exit;
}

$filas = $consulta->fetch_all(MYSQLI_ASSOC);

//dibuja la plantilla de la vista
inicioCabecera("usuarios");
cabecera();
finCabecera();
inicioCuerpo("USUARIOS", $barra);
cuerpo($filas, $filtros, $ordenesPermitidos, $puedeEditar);  //llamo a la vista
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
function cuerpo(array $filas, array $filtros, array $ordenesPermitidos, bool $puedeEditar)
{
?>
    <?php if($puedeEditar): ?>
        <a href="/aplicacion/usuarios/nuevoUsuario.php" class="boton">Añadir usuario</a>
        <br> <br>
    <?php endif; ?>

    <!-- Filtros y ordenación -->
    <form action="" method="get">
        <label>Nick:</label>
        <input type="text" name="nick" value="<?php echo $filtros["nick"] ?>">

        <label>Provincia:</label>
        <input type="text" name="provincia" value="<?php echo $filtros["provincia"] ?>">

        <label>Borrado:</label>
        <select name="borrado" class="for_select">
            <option value="" <?php echo ($filtros["borrado"] === "") ? "selected" : "" ?>>Todos</option>
            <option value="0" <?php echo ($filtros["borrado"] === "0") ? "selected" : "" ?>>No</option>
            <option value="1" <?php echo ($filtros["borrado"] === "1") ? "selected" : "" ?>>Sí</option>
        </select>

        <label>Ordenar por:</label>
        <select name="orden" class="for_select">
            <?php
                foreach($ordenesPermitidos as $columna => $texto)
                {
                    echo "<option value=\"$columna\" ". (($filtros["orden"] === $columna) ? "selected" : "") .">$texto</option>".PHP_EOL;
                }
            ?>
        </select>
        <select name="sentido" class="for_select">
            <option value="ASC" <?php echo ($filtros["sentido"] === "ASC") ? "selected" : "" ?>>Ascendente</option>
            <option value="DESC" <?php echo ($filtros["sentido"] === "DESC") ? "selected" : "" ?>>Descendente</option>
        </select>

        <input type="submit" name="filtrar" value="Filtrar" class="boton">
        <a href="/aplicacion/usuarios/index.php">Limpiar</a>
    </form>
    <br>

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
            <?php foreach($filas as $pos => $f): ?>
                <?php $foto = ($f["foto"] !== "") ? $f["foto"] : FOTO_DEFECTO; ?>
                <tr class="<?php echo ($pos % 2 == 0) ? "par" : "impar" ?>">
                    <td><?= $f["nick"] ?></td>
                    <td><?= $f["nombre"] ?></td>
                    <td><?= $f["nif"] ?></td>
                    <td><?= $f["direccion"] ?></td>
                    <td><?= $f["poblacion"] ?></td>
                    <td><?= $f["provincia"] ?></td>
                    <td><?= $f["cp"] ?></td>
                    <td><?= $f["fecha_nacimiento"] ?></td>
                    <td><?= ($f["borrado"] == 1) ? "Sí" : "No" ?></td>
                    <td><img src="/imagenes/fotos/<?= $foto ?>" alt="Foto" width="32"></td>
                    <td>
                        <a href="/aplicacion/usuarios/verUsuario.php?id=<?= $f["cod_usuario"] ?>">
                            <img src="/imagenes/24x24/ver.png" alt="ver">
                        </a>
                        <?php if($puedeEditar): ?>
                            <a href="/aplicacion/usuarios/modificarUsuario.php?id=<?= $f["cod_usuario"] ?>">
                                <img src="/imagenes/24x24/modificar.png" alt="modificar">
                            </a>
                            <?php if($f["borrado"] == 0): ?>
                                <a href="/aplicacion/usuarios/borrarUsuario.php?id=<?= $f["cod_usuario"] ?>">
                                    <img src="/imagenes/24x24/borrar.png" alt="borrar">
                                </a>
                            <?php endif; ?>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php
}
