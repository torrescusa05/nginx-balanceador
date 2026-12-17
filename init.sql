CREATE TABLE IF NOT EXISTS usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    rol VARCHAR(50) DEFAULT 'usuario',
    creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO usuarios (nombre, email, rol) VALUES
    ('Ana García', 'ana@ejemplo.com', 'admin'),
    ('Carlos López', 'carlos@ejemplo.com', 'editor'),
    ('Lucía Martínez', 'lucia@ejemplo.com', 'usuario');
