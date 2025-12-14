# Simulador de Juicios — Instrucciones de despliegue y prueba

Resumen rápido

Este proyecto es un simulador de juicios en PHP + MySQL (XAMPP). Incluye: gestión de juicios, etapas, dilemas y decisiones interactivas; roles asignables; feedback y sistema de logros (gamificación); generador de documentos a partir de plantillas.

Requisitos

- Windows con XAMPP (Apache + MySQL + PHP)
- MySQL accesible (las credenciales están en `conexion.php`)
- PowerShell (opcional) para ejecutar `run_migrations.ps1`

Migraciones (crear columnas/tablas necesarias)

1. Abrir PowerShell como administrador (opcional) y situarse en el directorio del proyecto:

```powershell
cd "C:\xampp\htdocs\simulador"
```

2. Ejecutar el script de migraciones (te pedirá la contraseña de MySQL):

```powershell
.\run_migrations.ps1 -MySqlUser root -Database law
```

Alternativa (phpMyAdmin):
- Importa los archivos SQL en la carpeta `db_migrations/` en el siguiente orden:
  1. `001_add_roles_allowed_to_opciones.sql`
  2. `002_create_achievements.sql`
  3. (Opcional) `003_sample_dilema.sql` — antes de ejecutar sustituye `<JUICIO_ID>` y `<ETAPA_ID>` por valores reales.

Qué hace cada migración

- `001_add_roles_allowed_to_opciones.sql`: añade la columna `roles_allowed` en `opciones` para permitir filtrar acciones por rol.
- `002_create_achievements.sql`: crea las tablas `achievements` y `user_achievements` y añade logros de ejemplo.
- `003_sample_dilema.sql`: inserta un dilema y varias opciones de ejemplo (reemplaza ids antes de ejecutar).

Archivos y funcionalidades nuevas/modificadas

- `api/get_stage.php`: devuelve etapa + dilema + opciones (filtra por rol si `roles_allowed` está definido).
- `api/decide.php`: procesa la decisión, guarda en `decisiones`, calcula puntos y asigna logros (devuelve `awarded`).
- `simulador.php`: interfaz de simulación, selección de rol, toasts y modal de logros.
- `admin_dilemas.php`, `admin_edit_dilema.php`, `admin_edit_opcion.php`: CRUD básico para dilemas y opciones.
- `generate_document.php` + `templates/`: generador de documentos desde plantillas.
- `run_migrations.ps1`: script para ejecutar las migraciones en Windows.
- `db_migrations/`: contiene todas las migraciones SQL.

Prueba rápida (flujo de usuario)

1. Abre el proyecto en `http://localhost/simulador/`.
2. Regístrate (`registro.php`) y luego inicia sesión (`index.php`).
3. En el `Dashboard`:
   - Crea un juicio (`Nuevo juicio`).
   - Genera etapas (`Generar etapas` desde la página del juicio si lo deseas).
4. Ejecuta la migración `003_sample_dilema.sql` (recuerda reemplazar `<JUICIO_ID>` y `<ETAPA_ID>`), o crea un dilema desde `Admin -> Dilemas` y añade opciones.
5. Entra en `Simulador` (`Simular audiencia`), selecciona un rol y responde un dilema. Deberías ver feedback y toasts si obtienes un logro.
6. Verifica tablas: `decisiones`, `user_achievements` y `achievements` para confirmar inserciones.

Notas de seguridad y mejoras pendientes

- Ya convertí múltiples consultas a prepared statements. Recomiendo revisar los demás scripts custom si modificas la lógica.
- Validar y sanitizar uploads (tamaño, tipo) si se suben archivos en producción.
- Añadir CSRF tokens a formularios críticos.
- Añadir roles/permiso a rutas de administración.

¿Problemas?

Si obtienes errores de tabla faltante, ejecuta las migraciones SQL o revisa `db_migrations/`. Si algo falla en ejecuciones, copia el mensaje de error y te ayudo a resolverlo.

---
Archivo creado automáticamente por el asistente; puedo adaptar este README con imágenes, comandos más detallados o scripts adicionales si lo deseas.
