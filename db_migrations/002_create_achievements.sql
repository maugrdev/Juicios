-- Migration: Crear tablas achievements y user_achievements
-- Ejecutar en la base de datos `law` (por ejemplo con phpMyAdmin o mysql CLI)

CREATE TABLE IF NOT EXISTS achievements (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  description TEXT,
  threshold_points INT NOT NULL DEFAULT 0,
  icon VARCHAR(255) DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS user_achievements (
  id INT AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT NOT NULL,
  achievement_id INT NOT NULL,
  fecha DATETIME NOT NULL,
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id_usuario) ON DELETE CASCADE,
  FOREIGN KEY (achievement_id) REFERENCES achievements(id) ON DELETE CASCADE,
  UNIQUE KEY ux_user_achievement (usuario_id, achievement_id)
);

-- Ejemplo: crear algunos logros de muestra
INSERT INTO achievements (name, description, threshold_points, icon) VALUES
('Primer dilema resuelto','Resuelve tu primer dilema en el simulador',10,NULL),
('Novato en pruebas','Acumula 50 puntos en total',50,NULL),
('Especialista','Acumula 200 puntos en total',200,NULL)
ON DUPLICATE KEY UPDATE name = VALUES(name);
