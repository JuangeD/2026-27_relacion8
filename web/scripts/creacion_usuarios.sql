CREATE TABLE `practica9`.`usuarios` (
    `cod_usuario` INT NOT NULL AUTO_INCREMENT , 
    `nick` VARCHAR(50) NOT NULL , 
    `nombre` VARCHAR(50) NOT NULL DEFAULT '' , 
    `nif` VARCHAR(10) NOT NULL DEFAULT '' , 
    `direccion` VARCHAR(50) NOT NULL , 
    `poblacion` VARCHAR(30) NOT NULL DEFAULT '' , 
    `provincia` VARCHAR(30) NOT NULL DEFAULT '' , 
    `cp` INT NOT NULL DEFAULT '00000' , 
    `fecha_nacimiento` DATE NOT NULL , 
    `borrado` BOOLEAN NOT NULL DEFAULT FALSE , 
    `foto` VARCHAR(50) NOT NULL DEFAULT '' , 
    PRIMARY KEY (`cod_usuario`), 
    UNIQUE `uq_usuarios01` (`nick`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_spanish2_ci;


/* Una vez creada la tabla de usuarios inserto varios usuarios de prueba */
INSERT INTO `usuarios` (`nick`, `nombre`, `nif`, `direccion`, `poblacion`, `provincia`, `cp`, `fecha_nacimiento`, `borrado`, `foto`) 
VALUES
  ('alumno', 'Alumno de Prueba', '12345678Z', 'Calle Infante Don Fernando, 12', 'Antequera', 'Málaga', '29200', '2004-05-14', FALSE, 'defecto.png'),
  ('profesor', 'Profesor Titular', '87654321X', 'Avenida de la Legión, 45', 'Antequera', 'Málaga', '29200', '1980-11-22', FALSE, 'defecto.png'),
  ('juange', 'Juan Gerardo', '11223344B', 'Calle Alameda, 8', 'Antequera', 'Málaga', '29200', '2003-08-19', FALSE, 'defecto.png'),
  ('laura_g', 'Laura Gómez Ruiz', '55667788C', 'Calle Larios, 21', 'Málaga', 'Málaga', '29015', '1999-03-10', FALSE, 'defecto.png'),
  ('carlos_m', 'Carlos Martín Pérez', '99887766D', 'Calle Recogidas, 34', 'Granada', 'Granada', '18005', '1995-07-02', TRUE, 'defecto.png');