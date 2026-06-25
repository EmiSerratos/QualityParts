# Configuración Git — Quality Parts → GitHub

Repositorio remoto: [github.com/EmiSerratos/QualityParts](https://github.com/EmiSerratos/QualityParts)

## Lo que ya está configurado en esta carpeta

| Configuración | Valor |
|---------------|--------|
| Repositorio Git | Inicializado en `PagWeb_QP` |
| Rama | `main` |
| Remote `origin` | `https://github.com/EmiSerratos/QualityParts.git` |
| Usuario (solo este proyecto) | Emilio Serratos |
| Email (solo este proyecto) | emilio.serratos@qualitypartsoe.com |

Verificar en cualquier momento:

```bash
cd "/Volumes/Emi SSD/Documentos/Quality Parts/PagWeb_QP"
git remote -v
git config user.name
git config user.email
git status
```

---

## Autenticación con GitHub

Tu Mac **ya puede conectar** con GitHub por HTTPS (el `git fetch` funcionó).

Si en el futuro pide usuario/contraseña al hacer `git push`:

1. **Usuario:** tu usuario de GitHub → `EmiSerratos`
2. **Contraseña:** NO uses la de GitHub. Usa un **Personal Access Token (PAT)**:
   - GitHub → **Settings** → **Developer settings** → **Personal access tokens**
   - Genera uno con permiso `repo`
   - Pégalo cuando Git pida contraseña

macOS suele guardar el token en Llavero para no pedirlo cada vez.

### Alternativa: SSH (opcional)

```bash
ssh-keygen -t ed25519 -C "emilio.serratos@qualitypartsoe.com"
eval "$(ssh-agent -s)"
ssh-add ~/.ssh/id_ed25519
cat ~/.ssh/id_ed25519.pub
```

Copia la clave pública en GitHub → **Settings** → **SSH and GPG keys** → **New SSH key**.

Luego cambia el remote:

```bash
git remote set-url origin git@github.com:EmiSerratos/QualityParts.git
```

---

## Importante: diferencia local vs GitHub

En GitHub hay una versión **más grande** (tienda, carrito, checkout, `css/site.css`, etc.).

Tu carpeta local es la versión **optimizada para GoDaddy** (landing + PHP, sin tienda).

Antes del primer push decide:

### Opción A — Subir la versión local (recomendado)

Reemplaza el contenido de GitHub con lo que tienes en tu Mac (incluye optimizaciones recientes).

```bash
cd "/Volumes/Emi SSD/Documentos/Quality Parts/PagWeb_QP"
git add .
git commit -m "Actualiza sitio optimizado para GoDaddy"
git push -u origin main
```

Si Git rechaza el push porque las historias no coinciden:

```bash
git push -u origin main --force-with-lease
```

`--force-with-lease` sobrescribe GitHub solo si nadie más subió cambios entretanto.

### Opción B — Combinar con lo que ya está en GitHub

Mantiene archivos viejos (tienda, carrito…) y mezcla con tu versión local. Puede generar conflictos.

```bash
git pull origin main --allow-unrelated-histories
# Resolver conflictos si aparecen
git push -u origin main
```

---

## Flujo diario (después del primer push)

```bash
cd "/Volumes/Emi SSD/Documentos/Quality Parts/PagWeb_QP"

# Ver cambios
git status
git diff

# Guardar cambios
git add .
git commit -m "Describe el cambio en una frase"

# Subir a GitHub
git push
```

---

## Archivos que NO se suben (`.gitignore`)

- `api/config.local.php` (contraseñas SMTP)
- `quality-parts-godaddy.zip`
- `.vscode/`
- `.DS_Store`

---

## Comandos útiles

```bash
# Ver historial
git log --oneline -10

# Ver qué hay en GitHub sin subir nada
git fetch origin
git diff main origin/main

# Deshacer cambios locales en un archivo (antes de commit)
git checkout -- nombre-archivo
```
