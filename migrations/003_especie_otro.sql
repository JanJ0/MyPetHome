-- Amplía la especie permitida sin reconstruir tablas ni modificar registros existentes.
-- Ejecutar una sola vez en la base mypethome.
ALTER TABLE mascotas
    MODIFY COLUMN especie ENUM('Perro', 'Gato', 'Otro') NOT NULL;
