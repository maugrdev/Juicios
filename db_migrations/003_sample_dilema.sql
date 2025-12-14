-- Sample data: insertar un dilema y opciones de ejemplo
-- Reemplaza <JUICIO_ID> por un id válido de tu tabla `juicios` y <ETAPA_ID> por el id de la etapa correspondiente (tabla `etapas_juicio`).

-- Insertar un dilema de ejemplo
INSERT INTO dilemas (juicio_id, etapa_id, titulo, descripcion)
VALUES (<JUICIO_ID>, <ETAPA_ID>, 'Admisión de prueba documental', 'Se presenta un documento cuya autenticidad es cuestionada. ¿Admitir la prueba o objetarla por falta de cadena de custodia?');

-- Obtener el id del dilema recién creado (si estás en CLI usa LAST_INSERT_ID() o en phpMyAdmin consulta la última fila)
-- Supongamos que el id generado es 1 — reemplaza según corresponda.

-- Opciones para el dilema (ejemplos)
INSERT INTO opciones (dilema_id, texto, es_correcta, justificacion, cita_legal, puntos, roles_allowed)
VALUES
(1, 'Admitir la prueba y evaluar su peso probatorio en el juicio', 0, 'Admitir sin objetar puede permitir su valoración, pero si hay dudas puede afectar la valoración de la prueba.', 'Código de Procedimientos, art. X - principio de valoración', 0, 'juez,defensa'),
(1, 'Objeción por falta de cadena de custodia y solicitar peritaje sobre autenticidad', 1, 'La objeción protege la integridad de la prueba y obliga a verificar su autenticidad mediante peritaje.', 'Ley de Pruebas, art. Y - custodia de pruebas', 10, 'fiscal,defensa'),
(1, 'Solicitar a la parte que aporte testigos que acrediten la procedencia del documento', 1, 'La prueba testimonial junto con el documento puede robustecer la autenticidad.', 'Código de Pruebas, art. Z', 5, 'fiscal,defensa,testigo');

-- Nota: ajusta los ids y textos según tu caso real.
-- Si tus tablas usan nombres o columnas distintas, adapta las sentencias.
