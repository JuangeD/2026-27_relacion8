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
        "TEXTO"=>"ver usuario"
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
    paginaError("No tienes permisos para ver usuarios");
    exit;
}

$puedeEditar = $acceso->puedePermiso(3);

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

/* El role no está en la tabla usuarios: se pregunta a la ACL */
$datos = $usuario;
$datos["role"] = "";
$codACL = $acl->getCodUsuario($usuario["nick"]);

if($codACL !== false)
    $datos["role"] = strval($acl->getUsuarioRole($codACL));

$roles = $acl->dameRoles();

//dibuja la plantilla de la vista
inicioCabecera("usuarios");
cabecera();
finCabecera();
inicioCuerpo("VER USUARIO", $barra);
cuerpo($datos, $roles, $puedeEditar);  //llamo a la vista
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
function cuerpo(array $datos, array $roles, bool $puedeEditar)
{
    formularioUsuario($datos, [], $roles, "ver");
?>
    <p>Borrado: <b><?php echo ($datos["borrado"] == 1) ? "Sí" : "No" ?></b></p>

    <?php if($puedeEditar): ?>
        <a href="/aplicacion/usuarios/modificarUsuario.php?id=<?php echo $datos["cod_usuario"] ?>">Modificar</a>
        <?php if($datos["borrado"] == 0): ?>
            <a href="/aplicacion/usuarios/borrarUsuario.php?id=<?php echo $datos["cod_usuario"] ?>">Borrar</a>
        <?php endif; ?>
    <?php endif; ?>
    <a href="/aplicacion/usuarios/index.php">Volver al listado</a>
<?php
}
