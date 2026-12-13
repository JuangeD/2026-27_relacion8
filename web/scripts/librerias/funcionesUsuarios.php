<?php

/* ====== FUNCIONES COMUNES DEL CRUD DE USUARIOS ====== */

// Foto que se muestra cuando el usuario no tiene ninguna (debe existir en /imagenes/fotos)
define("FOTO_DEFECTO", "defecto.png");

/**
 * Busca un usuario en la tabla usuarios a partir de su código
 * (sentencia preparada y parametrizada)
 *
 * @param mysqli $bd Conexión a la base de datos
 * @param int $codigo Código del usuario a buscar
 * @return array|false Devuelve la fila del usuario o false si no existe
 */
function obtenerUsuarioBD(mysqli $bd, int $codigo): array|false
{
    $usuario = false;

    $sentencia = $bd->prepare("SELECT cod_usuario, nick, nombre, nif, direccion, poblacion, provincia, cp, fecha_nacimiento, borrado, foto ".
                              "FROM usuarios WHERE cod_usuario = ?");

    if($sentencia)
    {
        $sentencia->bind_param("i", $codigo);

        if($sentencia->execute())
        {
            $consulta = $sentencia->get_result();
            $fila = $consulta->fetch_assoc();

            if($fila)
                $usuario = $fila;
        }

        $sentencia->close();
    }

    return $usuario;
}

/**
 * Valida los datos del formulario de usuario (nuevo y modificar)
 *
 * @param array $datos Datos recogidos del formulario (con todas las claves)
 * @param ACLBase $acl Objeto ACL para comprobar nick y role
 * @param bool $esNuevo True si es un usuario nuevo (se validan nick y contraseña)
 * @return array Array de errores en la forma campo => [mensajes]. Vacío si todo es correcto
 */
function validarDatosUsuario(array $datos, ACLBase $acl, bool $esNuevo): array
{
    $errores = [];

    if($esNuevo)
    {
        if($datos["nick"] === "" || !validaCadena($datos["nick"], 50, ""))
            $errores["nick"][] = "El nick es obligatorio (máximo 50 caracteres)";
        elseif($acl->existeUsuario($datos["nick"]))
            $errores["nick"][] = "Ya existe un usuario con ese nick";

        if($datos["contrasenia"] === "")
            $errores["contrasenia"][] = "La contraseña es obligatoria";
        elseif($datos["contrasenia"] !== $datos["confirmar"])
            $errores["confirmar"][] = "Las contraseñas no coinciden";
    }

    if($datos["nombre"] === "" || !validaCadena($datos["nombre"], 50, ""))
        $errores["nombre"][] = "El nombre es obligatorio (máximo 50 caracteres)";

    if($datos["nif"] !== "" && !validaExpresion($datos["nif"], "/^[XYZxyz\d]\d{7}[A-Za-z]$/", ""))
        $errores["nif"][] = "El NIF debe tener 8 dígitos y una letra (o ser un NIE)";

    if($datos["direccion"] === "" || !validaCadena($datos["direccion"], 50, ""))
        $errores["direccion"][] = "La dirección es obligatoria (máximo 50 caracteres)";

    if($datos["poblacion"] !== "" && !validaCadena($datos["poblacion"], 30, ""))
        $errores["poblacion"][] = "La población admite 30 caracteres como máximo";

    if($datos["provincia"] !== "" && !validaCadena($datos["provincia"], 30, ""))
        $errores["provincia"][] = "La provincia admite 30 caracteres como máximo";

    if($datos["cp"] !== "" && !validaExpresion($datos["cp"], "/^\d{5}$/", "00000"))
        $errores["cp"][] = "El código postal debe tener 5 dígitos";

    // El input type="date" envía la fecha como aaaa-mm-dd
    $fecha = DateTime::createFromFormat("Y-m-d", $datos["fecha_nacimiento"]);

    if($datos["fecha_nacimiento"] === "")
        $errores["fecha_nacimiento"][] = "La fecha de nacimiento es obligatoria";
    elseif($fecha === false || $fecha->format("Y-m-d") !== $datos["fecha_nacimiento"] || $datos["fecha_nacimiento"] > date("Y-m-d"))
        $errores["fecha_nacimiento"][] = "La fecha de nacimiento no es válida";

    if($datos["role"] === "" || !$acl->existeRole(intval($datos["role"])))
        $errores["role"][] = "Debes seleccionar un role válido";

    return $errores;
}

/**
 * Valida un fichero de foto subido (usando los datos que da $_FILES)
 *
 * @param array $fichero Elemento de $_FILES
 * @return string Mensaje de error o cadena vacía si es correcto
 */
function validarFotoUsuario(array $fichero): string
{
    $error = "";

    if($fichero["error"] != 0)
        $error = "No se ha podido subir la foto";
    elseif($fichero["size"] > 2 * 1024 * 1024)
        $error = "La foto no puede superar los 2 MB";
    elseif(!in_array($fichero["type"], ["image/jpeg", "image/png", "image/gif"]))
        $error = "La foto debe ser una imagen JPG, PNG o GIF";

    return $error;
}

/**
 * Genera un nombre aleatorio de 20 caracteres (más la extensión) para la foto.
 * Solo se debe llamar con una foto ya validada.
 *
 * @param array $fichero Elemento de $_FILES
 * @return string Nombre del fichero con el que se guardará
 */
function nombreFotoUsuario(array $fichero): string
{
    $extensiones = [
        "image/jpeg" => "jpg",
        "image/png"  => "png",
        "image/gif"  => "gif"
    ];

    $caracteres = "abcdefghijklmnopqrstuvwxyz0123456789";
    $nombre = "";

    for($i = 0; $i < 20; $i++)
    {
        $nombre .= $caracteres[rand(0, mb_strlen($caracteres) - 1)];
    }

    return $nombre . "." . $extensiones[$fichero["type"]];
}

/**
 * Dibuja el formulario de usuario. Se usa en nuevo, modificar y ver
 * (en ver los campos son de solo lectura)
 *
 * @param array $datos Datos a mostrar en el formulario
 * @param array $errores Errores de validación por campo
 * @param array $roles Roles disponibles (código => nombre)
 * @param string $modo "nuevo", "modificar" o "ver"
 */
function formularioUsuario(array $datos, array $errores, array $roles, string $modo): void
{
    $soloLectura = ($modo === "ver") ? "readonly" : "";
    $desactivado = ($modo === "ver") ? "disabled" : "";
    $nickLectura = ($modo === "nuevo") ? "" : "readonly"; // el nick solo se indica al crear
    $foto = ($datos["foto"] !== "") ? $datos["foto"] : FOTO_DEFECTO;

    // Campos de texto sencillos: clave => [etiqueta, ejemplo]
    $campos = [
        "nombre"    => ["Nombre", "Juan Gerardo Díaz Hurtado"],
        "nif"       => ["NIF", "12345678A"],
        "direccion" => ["Dirección", "C/ Ejemplo, 4"],
        "poblacion" => ["Población", "Antequera"],
        "provincia" => ["Provincia", "Málaga"],
        "cp"        => ["Código Postal", "29200"]
    ];
?>
    <form action="" method="post" enctype="multipart/form-data">
        <!-- NICK -->
        <label>Nick</label>
        <input type="text" name="nick" placeholder="jdiahur" value="<?php echo $datos["nick"] ?>" <?php echo $nickLectura ?>>
        <?php echo mostrarErroresLinea("nick", $errores, "span", true) ?>
        <br>

        <?php if($modo === "nuevo"): ?>
        <!-- CONTRASEÑA -->
        <label>Contraseña</label>
        <input type="password" name="contrasenia">
        <?php echo mostrarErroresLinea("contrasenia", $errores, "span", true) ?>
        <br>
        <label>Confirmar contraseña</label>
        <input type="password" name="confirmar">
        <?php echo mostrarErroresLinea("confirmar", $errores, "span", true) ?>
        <br>
        <?php endif; ?>

        <?php
            foreach($campos as $campo => $info)
            {
                echo "<label>{$info[0]}</label>".PHP_EOL;
                echo "<input type=\"text\" name=\"$campo\" placeholder=\"{$info[1]}\" value=\"{$datos[$campo]}\" $soloLectura>".PHP_EOL;
                echo mostrarErroresLinea($campo, $errores, "span", true);
                echo "<br>".PHP_EOL;
            }
        ?>

        <!-- FECHA DE NACIMIENTO -->
        <label>Fecha de nacimiento</label>
        <input type="date" name="fecha_nacimiento" value="<?php echo $datos["fecha_nacimiento"] ?>" <?php echo $soloLectura ?>>
        <?php echo mostrarErroresLinea("fecha_nacimiento", $errores, "span", true) ?>
        <br>

        <!-- ROLE -->
        <label>Role</label>
        <select name="role" class="for_select" <?php echo $desactivado ?>>
            <option value="">-- Selecciona --</option>
            <?php
                foreach($roles as $codigo => $nombreRole)
                {
                    echo "<option value=\"$codigo\" ". (((string)$codigo === (string)$datos["role"]) ? "selected" : "") .">$nombreRole</option>".PHP_EOL;
                }
            ?>
        </select>
        <?php echo mostrarErroresLinea("role", $errores, "span", true) ?>
        <br>

        <!-- FOTO -->
        <label>Foto</label>
        <?php if($modo !== "nuevo"): ?>
            <img src="/imagenes/fotos/<?php echo $foto ?>" alt="Foto del usuario" width="100">
        <?php endif; ?>
        <?php if($modo !== "ver"): ?>
            <input type="file" name="foto">
        <?php endif; ?>
        <?php echo mostrarErroresLinea("foto", $errores, "span", true) ?>
        <br> <br>

        <?php if($modo === "nuevo"): ?>
            <input type="submit" name="anadir" value="Añadir" class="boton">
        <?php elseif($modo === "modificar"): ?>
            <input type="submit" name="modificar" value="Guardar cambios" class="boton">
        <?php endif; ?>
    </form>
<?php
}
