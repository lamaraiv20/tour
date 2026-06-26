# 🚀 Guía para subir BoliviaXplore a InfinityFree

Sigue estos pasos en orden. Tardarás unos 15-20 minutos.

---

## 1. Crear la cuenta y el sitio
1. Entra a **https://infinityfree.com** y crea una cuenta gratis.
2. Crea un **nuevo sitio (Account)**. Te darán un subdominio gratis (ej. `tusitio.infinityfreeapp.com`) o puedes conectar tu propio dominio.
3. Espera unos minutos a que el sitio se active.

## 2. Crear la base de datos MySQL
1. En el panel del sitio, ve a **MySQL Databases**.
2. Crea una base de datos, por ejemplo `tours_db`. El sistema le pondrá un prefijo:
   - **Database name:** `epiz_XXXXXXXX_tours_db`
   - **Username:** `epiz_XXXXXXXX`
   - **Host:** `sqlXXX.infinityfree.com`
3. Anota esos 3 datos + la **contraseña** de tu cuenta (es la misma del panel).

## 3. Importar la base de datos
1. En **MySQL Databases**, haz clic en **Admin (phpMyAdmin)** de tu base de datos.
2. Selecciona tu base `epiz_XXXXXXXX_tours_db` a la izquierda.
3. Ve a la pestaña **Importar (Import)**.
4. Sube el archivo **`deploy/tours_db.sql`** (el de esta carpeta) y pulsa **Continuar**.
   - ✅ Este archivo ya viene limpio (sin `DEFINER`), así que las vistas se importan sin error.

## 4. Configurar la conexión
1. Abre **`config/db.php`** y edita SOLO el bloque de **PRODUCCIÓN** con tus datos del paso 2:
   ```php
   define('DB_HOST', 'sqlXXX.infinityfree.com');       // tu Host
   define('DB_NAME', 'epiz_XXXXXXXX_tours_db');         // tu Database
   define('DB_USER', 'epiz_XXXXXXXX');                  // tu Username
   define('DB_PASS', 'TU_CONTRASEÑA');                  // tu contraseña
   ```
   > El bloque LOCAL no se toca: el sitio detecta solo si está en tu PC o en el hosting.

## 5. Subir los archivos por FTP
1. En el panel, ve a **FTP Accounts** y copia: Host FTP, Usuario y Contraseña.
2. Descarga **FileZilla** (https://filezilla-project.org) y conéctate con esos datos.
3. Entra a la carpeta **`htdocs`** del servidor.
4. **Sube TODO el contenido** de la carpeta `TOURS` dentro de `htdocs`:
   - `index.php`, `paquete.php`, `reservar.php`
   - carpetas `admin/`, `assets/`, `config/`, `includes/`
   - `videohero.mp4` ✅ (2.4 MB, sí va)

### ⚠️ NO subas esto:
- ❌ **`videodash.mp4`** (144 MB) → InfinityFree rechaza archivos grandes. No se usa en la web.
- ❌ La carpeta **`deploy/`** (es solo para ti).
- ❌ **`config/migracion_reservas.sql`** (ya está aplicado en el dump).

## 6. Activar PHP 8 y HTTPS
1. En el panel, en **PHP Version**, elige **PHP 8.1 u 8.2**.
2. En **Free SSL Certificates**, activa el certificado para tener `https://`.

## 7. ¡Listo! Probar
- Abre tu dominio: la portada debe cargar con el video y los paquetes de La Paz.
- Prueba una reserva en un paquete.
- Entra al panel admin: `tudominio.com/admin/login.php`
  - Usuario: `admin` · Contraseña: `admin123`
  - **Cambia esta contraseña pronto.**

---

## Notas
- **Imágenes:** algunas usan enlaces de Unsplash (se ven al instante). Si subes fotos propias, ponlas en `assets/img/` y actualiza `imagen_principal` del paquete.
- **Límites del plan gratis:** ~50.000 visitas/día y archivos < 10 MB. Suficiente para empezar.
- **Si algo falla:** revisa que los 4 datos de `config/db.php` sean exactos (un espacio de más rompe la conexión).
