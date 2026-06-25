# Guía de despliegue en GoDaddy — Quality Parts

Sitio estático + PHP mínimo. Requiere **hosting Linux con PHP 7.4+** (no sirve solo hosting estático).

---

## Opción A — Subir ZIP (recomendado)

### 1. Crear el paquete en tu Mac

```bash
cd "/Volumes/Emi SSD/Documentos/Quality Parts/PagWeb_QP"
chmod +x empaquetar.sh
./empaquetar.sh
```

Se genera **`quality-parts-godaddy.zip`** con todo lo necesario (sin contraseñas locales).

### 2. Subir a GoDaddy

1. Entra a **GoDaddy → Mi producto → Hosting → Administrar → cPanel**
2. Abre **Administrador de archivos**
3. Entra a **`public_html`** (raíz del sitio)
4. Si hay archivos viejos del sitio anterior, respáldalos o bórralos
5. Pulsa **Cargar** → sube `quality-parts-godaddy.zip`
6. Clic derecho en el ZIP → **Extraer** → confirma en `public_html`
7. Borra el `.zip` del servidor (opcional, ahorra espacio)

### 3. Verificar instalación

Abre en el navegador:

```
https://tudominio.com/api/verificar.php
```

Debe mostrar todas las comprobaciones en verde. Si falta alguna imagen, revisa la sección **Imágenes necesarias** más abajo.

**Elimina `api/verificar.php`** cuando termines (seguridad).

### 4. Probar el sitio

- Inicio: `https://tudominio.com/` (redirige solo)
- Página principal: `https://tudominio.com/quality_parts_index.html`
- Formulario: sección Contacto → enviar prueba
- API banners: `https://tudominio.com/api/banners.php` → debe responder JSON

---

## Opción B — Subir carpeta por FTP

Usa FileZilla o el administrador de archivos de cPanel. Sube **el contenido** de la carpeta del proyecto (no la carpeta padre) directamente a `public_html`:

```
public_html/
├── index.html
├── quality_parts_index.html
├── .htaccess
├── .user.ini
├── qp_blanco.png
├── wa.png
├── banner_1.png
├── banner_2.png
├── api/
├── js/
└── assets/
```

---

## Imágenes necesarias (sube manualmente si faltan)

Estas imágenes **no están en el repositorio** y debes tenerlas en tu carpeta local antes de empaquetar:

| Archivo | Ubicación | Uso |
|---------|-----------|-----|
| `qp_blanco.png` | Raíz | Logo navbar y marquee |
| `wa.png` | Raíz | Icono WhatsApp flotante |
| `banner_1.png`, `banner_2.png`, … | Raíz | Carrusel del inicio |
| `assets/mercadolibre-logo.png` | assets/ | Sección promociones |
| `assets/promos/*.png` | assets/promos/ | Fotos de productos |
| `assets/marcas/*.png` | assets/marcas/ | Logos de marcas (varios ya incluidos como SVG) |

Lista completa en **`assets/IMAGENES-NECESARIAS.txt`**.

### Banners del carrusel

Nombra los archivos así en la **raíz** de `public_html`:

- `banner_1.png`
- `banner_2.jpg`
- `banner_3.webp`

El sitio los detecta automáticamente. Para agregar uno nuevo, solo súbelo con prefijo `banner_`.

---

## Correo del formulario de contacto

Los mensajes van a: **emilio.serratos@qualitypartsoe.com**

### Paso 1 — Crear buzón en GoDaddy

cPanel → **Cuentas de correo electrónico** → crear:

- `noreply@qualitypartsoe.com` (remitente del sitio)

El remitente en `api/config.php` **debe ser un correo real** de tu dominio.

### Paso 2 — Probar con mail() nativo

1. Sube el sitio
2. Envía el formulario de contacto
3. Revisa bandeja y **spam** de emilio.serratos@qualitypartsoe.com

### Paso 3 — Si no llegan correos: activar SMTP

En el servidor, crea **`api/config.local.php`** (no lo subas a Git con la contraseña):

```php
<?php
return [
    'use_smtp' => true,
    'smtp_user' => 'noreply@qualitypartsoe.com',
    'smtp_pass' => 'TU_CONTRASEÑA',
];
```

Datos SMTP GoDaddy:

| Campo | Valor |
|-------|--------|
| Host | `smtpout.secureserver.net` |
| Puerto | `465` |
| Seguridad | SSL |

Puedes copiar la plantilla desde `api/config.example.php`.

---

## HTTPS (SSL)

GoDaddy suele incluir SSL gratis. En cPanel → **SSL/TLS Status** → activar para tu dominio.

Cuando esté activo, descomenta en **`.htaccess`** (al final del archivo) las 3 líneas de redirección HTTPS.

---

## Requisitos del plan

| Requisito | Detalle |
|-----------|---------|
| Tipo de hosting | Linux con cPanel |
| PHP | 7.4 o superior |
| Extensiones | `mbstring`, `openssl` (incluidas por defecto) |
| NO compatible | Solo hosting estático sin PHP |

---

## Probar en local (Mac)

```bash
cd "/Volumes/Emi SSD/Documentos/Quality Parts/PagWeb_QP"
php -S localhost:8080
```

Abre: http://localhost:8080/quality_parts_index.html

En local el correo puede fallar; en GoDaddy funcionará con el buzón del dominio.

---

## Resolución de problemas

| Problema | Solución |
|----------|----------|
| Página en blanco | Verifica que PHP esté activo; revisa errores en cPanel → Errores |
| 403 en api/ | Permisos: carpetas 755, archivos 644 |
| Formulario no envía | Abre verificar.php; activa SMTP con config.local.php |
| Carrusel vacío | Sube `banner_1.png` a la raíz de public_html |
| Imágenes rotas | Revisa assets/IMAGENES-NECESARIAS.txt |

---

## Mantenimiento rápido

- **Nuevo banner:** sube `banner_N.png` a la raíz
- **Cambiar correo destino:** edita `mail_to` en `api/config.php`
- **Nueva promoción:** edita la sección `#promociones` en `quality_parts_index.html`
