-- Insertar dilemas para cada etapa del juicio 1
INSERT INTO dilemas (juicio_id, etapa_id, titulo, descripcion) VALUES
(1, 1, '¿Cómo presentar la demanda?', 'Decide la estrategia para presentar formalmente la demanda de incumplimiento de contrato.'),
(1, 2, '¿Cómo responder al emplazamiento?', 'Define la respuesta del acusado al emplazamiento y la estrategia de defensa.'),
(1, 3, '¿Cómo contestar la demanda?', 'Elige el enfoque para contestar los argumentos del demandante.'),
(1, 5, '¿Qué argumentos presentar?', 'Define los argumentos finales basados en las pruebas presentadas.'),
(1, 6, '¿Cuál es tu sentencia?', 'Redacta la sentencia final considerando todos los argumentos presentados.');

-- Insertar opciones para dilema de etapa 1 (juez, abogado_acusador)
INSERT INTO opciones (dilema_id, texto, roles_allowed, es_correcta, puntos, justificacion, cita_legal) VALUES
((SELECT id FROM dilemas WHERE juicio_id=1 AND etapa_id=1 LIMIT 1), 'Presentar demanda escrita con todos los documentos', 'juez,abogado_acusador', 1, 10, 'Procedimiento formal correcto.', 'CPC Art. 250'),
((SELECT id FROM dilemas WHERE juicio_id=1 AND etapa_id=1 LIMIT 1), 'Presentar demanda verbalmente', 'abogado_acusador', 0, 3, 'Incompleto, no tiene validez legal.', 'CPC Art. 250'),
((SELECT id FROM dilemas WHERE juicio_id=1 AND etapa_id=1 LIMIT 1), 'Esperar a que el demandado actúe primero', 'abogado_defensor,testigo', 0, 1, 'Estrategia pasiva, pierde iniciativa.', 'CPC Art. 250');

-- Insertar opciones para dilema de etapa 2 (abogado_defensor, acusado)
INSERT INTO opciones (dilema_id, texto, roles_allowed, es_correcta, puntos, justificacion, cita_legal) VALUES
((SELECT id FROM dilemas WHERE juicio_id=1 AND etapa_id=2 LIMIT 1), 'Presentar excepciones perentorias', 'abogado_defensor,acusado', 1, 8, 'Defensa adecuada desde el inicio.', 'CPC Art. 271'),
((SELECT id FROM dilemas WHERE juicio_id=1 AND etapa_id=2 LIMIT 1), 'Aceptar sin defensa', 'acusado', 0, 2, 'Debilita la posición legal.', 'CPC Art. 271'),
((SELECT id FROM dilemas WHERE juicio_id=1 AND etapa_id=2 LIMIT 1), 'Negociar directamente con demandante', 'abogado_defensor', 1, 7, 'Posible solución extrajudicial.', 'CPC Art. 271');

-- Insertar opciones para dilema de etapa 3 (abogado_defensor, testigo)
INSERT INTO opciones (dilema_id, texto, roles_allowed, es_correcta, puntos, justificacion, cita_legal) VALUES
((SELECT id FROM dilemas WHERE juicio_id=1 AND etapa_id=3 LIMIT 1), 'Contestar punto por punto', 'abogado_defensor,testigo', 1, 9, 'Contesta todos los cargos específicos.', 'CPC Art. 299'),
((SELECT id FROM dilemas WHERE juicio_id=1 AND etapa_id=3 LIMIT 1), 'Negar todo globalmente', 'abogado_defensor', 0, 3, 'Estrategia débil, sin fundamento.', 'CPC Art. 299'),
((SELECT id FROM dilemas WHERE juicio_id=1 AND etapa_id=3 LIMIT 1), 'Reconocer parcialmente', 'abogado_defensor,acusado', 1, 6, 'Demuestra buena fe parcial.', 'CPC Art. 299');

-- Insertar opciones para dilema de etapa 5 (juez, abogado_acusador)
INSERT INTO opciones (dilema_id, texto, roles_allowed, es_correcta, puntos, justificacion, cita_legal) VALUES
((SELECT id FROM dilemas WHERE juicio_id=1 AND etapa_id=5 LIMIT 1), 'Resumir coherentemente y citar jurisprudencia', 'juez,abogado_acusador', 1, 10, 'Argumentación sólida y jurídica.', 'CPC Art. 450'),
((SELECT id FROM dilemas WHERE juicio_id=1 AND etapa_id=5 LIMIT 1), 'Presentar nuevas pruebas', 'abogado_acusador', 0, 2, 'No es momento, ya está cerrado el período probatorio.', 'CPC Art. 450'),
((SELECT id FROM dilemas WHERE juicio_id=1 AND etapa_id=5 LIMIT 1), 'Atacar personalmente al contrario', 'abogado_acusador', 0, 1, 'Impropio, afecta credibilidad.', 'CPC Art. 450');

-- Insertar opciones para dilema de etapa 6 (juez, testigo, acusado)
INSERT INTO opciones (dilema_id, texto, roles_allowed, es_correcta, puntos, justificacion, cita_legal) VALUES
((SELECT id FROM dilemas WHERE juicio_id=1 AND etapa_id=6 LIMIT 1), 'Sentencia a favor del demandante por incumplimiento probado', 'juez', 1, 12, 'Resolución fundamentada en pruebas.', 'CPC Art. 500'),
((SELECT id FROM dilemas WHERE juicio_id=1 AND etapa_id=6 LIMIT 1), 'Sentencia a favor del demandado', 'juez,acusado', 0, 4, 'Si hay pruebas claras, es incorrecta.', 'CPC Art. 500'),
((SELECT id FROM dilemas WHERE juicio_id=1 AND etapa_id=6 LIMIT 1), 'No fallar, pedir apelación', 'juez,testigo', 0, 2, 'Abdicación de función judicial.', 'CPC Art. 500');
