<?php
include_once(dirname(__FILE__)."/../../cabecera.php");
include_once(RUTABASE."/scripts/librerias/funcionesUsuarios.php");

//controlador
$barra=[
    [
        "TEXTO"=>"inicio",
        "ENLACE"=>"/index.php"
    ],
    [
        "TEXTO"=>"index usuarios",
        "ENLACE"=>"/aplicacion/usuarios/index.php"
    ],
    [
        "TEXTO"=>"borrar usuario"
    ]
];

/* Control de acceso: usuario validado con permisos 2 y 3 */
if(!$acceso->hayUsuario())
{
    $_SESSION["request"] = $_SERVER["REQUEST_URI"];
    header("Location: /aplicacion/acceso/login.php");
    exit;
}

if(!$acceso->puedePermiso(2) || !$acceso->puedePermiso(3))
{
    paginaError("No tienes permisos para borrar usuarios");
    exit;
}

/* Conexión a la base de datos */
$bd = new mysqli($serv, $user, $pass, $basedatos);

if($bd->connect_errno)
{
    paginaError("No se ha podido establecer conexión con la base de datos");
    exit;
}

$bd->set_charset("utf8");

/* Compruebo que el usuario existe */
$codigo = isset($_GET["id"]) ? intval($_GET["id"]) : 0;
$usuario = obtenerUsuarioBD($bd, $codigo);

if($usuario === false)
{
    paginaError("El usuario indicado no existe");
    exit;
}

$errores = [];

/* Confirmación del borrado: es siempre LÓGICO (borrado = 1), nunca físico */
if(isset($_POST["confirmar"]) && $usuario["borrado"] == 0)
{
    $codACL = $acl->getCodUsuario($usuario["nick"]);
    $borrado = false;

    // 1.- Primero se marca como borrado en la tabla usuarios
    $sentencia = $bd->prepare("UPDATE usuarios SET borrado = 1 WHERE cod_usuario = ?");

    if($sentencia)
    {
        $sentencia->bind_param("i", $usuario["cod_usuario"]);
        $borrado = $sentencia->execute();
        $sentencia->close();
    }

    // 2.- Después, también en la ACL
    if($borrado && ($codACL === false || !$acl->setBorrado($codACL, true)))
    {
        // Si la ACL falla, deshago el borrado en la tabla
        $bd->query("UPDATE usuarios SET borrado = 0 WHERE cod_usuario = ".intval($usuario["cod_usuario"]));
        $borrado = false;
    }

    if($borrado)
    {
        header("Location: /aplicacion/usuarios/index.php");
        exit;
    }

    $errores["general"][] = "No se ha podido borrar el usuario";
}

/* Datos para mostrar el usuario (el role se pregunta a la ACL) */
$datos = $usuario;
$datos["role"] = "";
$codACLVista = $acl->getCodUsuario($usuario["nick"]);

if($codACLVista !== false)
    $datos["role"] = strval($acl->getUsuarioRole($codACLVista));

$roles = $acl->dameRoles();

//dibuja la plantilla de la vista
inicioCabecera("usuarios");
cabecera();
finCabecera();
inicioCuerpo("BORRAR USUARIO", $barra);
cuerpo($datos, $errores, $roles);  //llamo a la vista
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
function cuerpo(array $datos, array $errores, array $roles)
{
    echo mostrarErroresLinea("general", $errores, "div", true);

    formularioUsuario($datos, [], $roles, "ver");
?>
    <hr>
    <?php if($datos["borrado"] == 1): ?>
        <p>Este usuario ya está borrado.</p>
    <?php else: ?>
        <p>¿Seguro que quieres borrar a este usuario?</p>
        <form action="" method="post">
            <input type="submit" name="confirmar" value="Confirmar borrado" class="boton">
        </form>
    <?php endif; ?>
    <br>
    <a href="/aplicacion/usuarios/index.php">Volver al listado</a>
    <a href="/aplicacion/usuarios/verUsuario.php?id=<?php echo $datos["cod_usuario"] ?>">Cancelar</a>
<?php
}
