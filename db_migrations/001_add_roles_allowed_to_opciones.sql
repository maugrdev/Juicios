-- Migration: Añadir columna roles_allowed a la tabla `opciones`
-- Ejecutar en la base de datos `law` (por ejemplo con phpMyAdmin o mysql CLI)

ALTER TABLE opciones
  ADD COLUMN roles_allowed VARCHAR(255) NULL DEFAULT NULL AFTER texto;

-- Nota: el campo `roles_allowed` puede contener una lista separada por comas
-- de roles permitidos, por ejemplo: 'juez,fiscal,defensa'
-- Si el campo es NULL o vacío, la opción estará disponible para todos los roles.

-- Ejemplo: establecer una opción para solo fiscales y defensas
-- UPDATE opciones SET roles_allowed = 'fiscal,defensa' WHERE id = 123;
