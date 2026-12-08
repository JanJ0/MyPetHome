CREATE DATABASE IF NOT EXISTS mypethome
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE mypethome;

CREATE TABLE IF NOT EXISTS administradores (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(120) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    fecha_creacion TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS mascotas (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    especie ENUM('Perro', 'Gato', 'Otro') NOT NULL,
    raza VARCHAR(100) NOT NULL DEFAULT '',
    edad TINYINT UNSIGNED NOT NULL DEFAULT 0,
    ubicacion VARCHAR(120) NOT NULL,
    sexo ENUM('Hembra', 'Macho', '') NOT NULL DEFAULT '',
    tamano ENUM('Pequeño', 'Mediano', 'Grande') NOT NULL DEFAULT 'Mediano',
    descripcion TEXT NOT NULL,
    estado ENUM('Disponible', 'En proceso', 'Adoptada') NOT NULL DEFAULT 'Disponible',
    imagen VARCHAR(255) NOT NULL DEFAULT '',
    fecha_registro TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_especie_estado (especie, estado),
    INDEX idx_ubicacion (ubicacion),
    INDEX idx_fecha (fecha_registro)
) ENGINE=InnoDB;

INSERT INTO mascotas (nombre, especie, raza, edad, ubicacion, sexo, tamano, descripcion, estado, imagen) VALUES
('Mateo','Perro','Mestizo',2,'Barcelona','Macho','Mediano','Activo, cariñoso y muy sociable. Disfruta de los paseos largos y de conocer gente nueva.','Disponible','https://images.unsplash.com/photo-1552053831-71594a27632d?auto=format&fit=crop&w=900&q=85'),
('Clara','Gato','Europeo',1,'Madrid','Hembra','Pequeño','Dulce, tranquila y juguetona. Busca un hogar sereno donde compartir sus tardes.','Disponible','https://images.unsplash.com/photo-1573865526739-10659fec78a5?auto=format&fit=crop&w=900&q=85'),
('Luna','Perro','Labrador',3,'Valencia','Hembra','Grande','Le encanta estar acompañada y salir a explorar. Tiene un carácter afectuoso.','Disponible','https://images.unsplash.com/photo-1543466835-00a7907e9de1?auto=format&fit=crop&w=900&q=85'),
('Milo','Gato','Atigrado',2,'Sevilla','Macho','Pequeño','Curioso y cercano. Cuando entra en confianza, siempre encuentra un lugar a tu lado.','Disponible','https://images.unsplash.com/photo-1514888286974-6c03e2ca1dba?auto=format&fit=crop&w=900&q=85'),
('Toby','Perro','Beagle',4,'Málaga','Macho','Mediano','Un compañero alegre y leal, preparado para empezar una nueva etapa.','Disponible','https://images.unsplash.com/photo-1507146426996-ef05306b995a?auto=format&fit=crop&w=900&q=85'),
('Nala','Gato','Común europeo',1,'Bilbao','Hembra','Pequeño','Juguetona y dulce. Le gustan las ventanas soleadas y los juegos tranquilos.','Disponible','https://images.unsplash.com/photo-1533738363-b7f9aef128ce?auto=format&fit=crop&w=900&q=85'),
('Rocky','Perro','Mestizo',2,'Barcelona','Macho','Mediano','Activo, cariñoso y muy sociable.','Disponible','https://pampermut.com/blog/wp-content/uploads/2025/02/Plantilla-Blog-1733-x-1155-px-13-1155x770.jpg'),
('Canela','Gato','Común europeo',1,'Bilbao','Hembra','Pequeño','Juguetona y dulce.','Disponible','https://muyinteresante.okdiario.com/wp-content/uploads/sites/5/2022/10/12/6345ef20371a9.jpeg');

INSERT IGNORE INTO administradores (nombre, email, password) VALUES
('Administrador', 'admin@correo.com', '$2y$10$e7L.4s3a.2ayS9pTkz8RUuXmzIRhWCNihi7Fp9ggc8iqlka3txtFa');