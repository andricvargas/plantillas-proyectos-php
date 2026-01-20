# Guía de Documentación - Proyectos PHP
## Mantener Documentación Actualizada y Útil

> **📋 Propósito**: Esta guía establece estándares y mejores prácticas para documentar proyectos PHP de manera efectiva, basada en la experiencia del Sistema de Citas Dentales.

## 📚 Principios de Documentación

### 1. Documentación como Código
- Tratar la documentación como parte del código
- Mantenerla en el mismo repositorio
- Versionarla junto con el código
- Revisarla en cada pull request

### 2. Documentación Viva
- Actualizar con cada cambio significativo
- Mantener ejemplos actualizados
- Verificar que los enlaces funcionen
- Eliminar información obsoleta

### 3. Orientada al Usuario
- Escribir para diferentes audiencias
- Usar lenguaje claro y conciso
- Incluir ejemplos prácticos
- Proporcionar contexto suficiente

## 📁 Estructura de Documentación

### Estructura Recomendada
```
proyecto/
├── README.md                    # Punto de entrada principal
├── _Documentacion/              # Documentación técnica
│   ├── 0_GUIA_ACTUALIZACION_DOCUMENTACION.md
│   ├── API_ENDPOINTS.md         # Documentación de API
│   ├── ESTRUCTURA_PROYECTO.md   # Arquitectura del sistema
│   ├── CONFIGURACION.md         # Configuración del proyecto
│   ├── ESTADO_ACTUAL.md         # Estado actual del desarrollo
│   ├── REGLAS_NEGOCIO.md        # Reglas de negocio
│   ├── GUIA_DESARROLLO.md       # Guía para desarrolladores
│   ├── GUIA_DESPLIEGUE.md       # Guía de despliegue
│   ├── INSTALACION.md           # Guía de instalación
│   ├── PLANTILLAS_CODIGO.md     # Plantillas y ejemplos
│   └── SISTEMA_USUARIOS_SEGURIDAD.md
├── docs/                        # Documentación adicional
│   ├── api/                     # Documentación detallada de API
│   ├── user-guide/              # Guía de usuario
│   └── architecture/            # Documentación de arquitectura
└── CHANGELOG.md                 # Historial de cambios
```

## 📝 Tipos de Documentación

### 1. README.md - Punto de Entrada

#### Estructura del README
```markdown
# [Nombre del Proyecto]

## 📋 Descripción
Breve descripción del proyecto, su propósito y características principales.

## 🚀 Características
- Lista de características principales
- Funcionalidades implementadas
- Tecnologías utilizadas

## 📋 Requisitos
- PHP 8.2+
- PostgreSQL 12+
- Composer
- Git

## 🛠️ Instalación
```bash
# Pasos de instalación
git clone [url]
cd proyecto
composer install
cp .env.example .env
# ... más pasos
```

## 🎯 Uso
### Uso básico
```php
// Ejemplo de código
$proyecto = new Proyecto();
$resultado = $proyecto->ejecutar();
```

## 📚 Documentación
- [API Endpoints](_Documentacion/API_ENDPOINTS.md)
- [Guía de Desarrollo](_Documentacion/GUIA_DESARROLLO.md)
- [Configuración](_Documentacion/CONFIGURACION.md)

## 🤝 Contribución
1. Fork del proyecto
2. Crear rama para feature
3. Commit de cambios
4. Push a la rama
5. Crear Pull Request

## 📄 Licencia
Este proyecto está bajo la Licencia MIT.

## 📞 Soporte
- Issues: [GitHub Issues](url)
- Email: soporte@proyecto.com
```

### 2. Documentación de API

#### Estructura de API_ENDPOINTS.md
```markdown
# API Endpoints - [Nombre del Proyecto]

## 📋 Información General
- **Base URL**: `http://localhost:8080/api`
- **Versión**: 1.0
- **Formato**: JSON
- **Autenticación**: Bearer Token

## 🔐 Autenticación

### POST /auth/login
Iniciar sesión de usuario.

**Parámetros:**
```json
{
    "email": "usuario@ejemplo.com",
    "password": "password123"
}
```

**Respuesta Exitosa (200):**
```json
{
    "success": true,
    "message": "Login exitoso",
    "data": {
        "token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...",
        "user": {
            "id": 1,
            "nombre": "Usuario",
            "email": "usuario@ejemplo.com",
            "rol": "usuario"
        }
    }
}
```

**Respuesta de Error (401):**
```json
{
    "success": false,
    "message": "Credenciales inválidas",
    "errors": []
}
```

## 👥 Usuarios

### GET /usuarios
Obtener lista de usuarios.

**Headers:**
```
Authorization: Bearer {token}
```

**Parámetros de Query:**
- `page` (int): Número de página (opcional)
- `limit` (int): Registros por página (opcional)
- `search` (string): Término de búsqueda (opcional)

**Respuesta Exitosa (200):**
```json
{
    "success": true,
    "data": [
        {
            "id": 1,
            "nombre": "Usuario 1",
            "email": "usuario1@ejemplo.com",
            "rol": "usuario",
            "activo": true,
            "created_at": "2025-01-01 10:00:00"
        }
    ],
    "pagination": {
        "current_page": 1,
        "per_page": 10,
        "total": 1,
        "total_pages": 1
    }
}
```
```

### 3. Documentación de Arquitectura

#### Estructura de ESTRUCTURA_PROYECTO.md
```markdown
# Estructura del Proyecto - [Nombre del Proyecto]

## 🏗️ Arquitectura General

### Patrón MVC
El proyecto sigue el patrón Model-View-Controller (MVC) con las siguientes capas:

- **Modelos**: Representan las entidades del dominio
- **Vistas**: Interfaz de usuario (HTML, CSS, JS)
- **Controladores**: Lógica de control y coordinación

### Capas Adicionales
- **Servicios**: Lógica de negocio
- **DAOs**: Acceso a datos
- **Helpers**: Lógica de presentación
- **Middleware**: Funcionalidades transversales

## 📁 Estructura de Directorios

```
proyecto/
├── app/                    # Lógica de la aplicación
│   ├── Controllers/        # Controladores MVC
│   │   ├── BaseController.php
│   │   ├── HomeController.php
│   │   └── UsuarioController.php
│   ├── Models/            # Modelos de datos
│   │   ├── BaseModel.php
│   │   └── Usuario.php
│   ├── Services/          # Lógica de negocio
│   │   ├── BaseService.php
│   │   └── UsuarioService.php
│   ├── DAO/               # Acceso a datos
│   │   ├── BaseDAO.php
│   │   └── UsuarioDAO.php
│   ├── Helpers/           # Helpers de vista
│   │   ├── BaseViewHelper.php
│   │   └── UsuarioViewHelper.php
│   ├── Middleware/        # Middleware
│   │   ├── AuthMiddleware.php
│   │   └── CSRFMiddleware.php
│   ├── Config/            # Configuración
│   │   ├── Database.php
│   │   └── Router.php
│   └── Routes/            # Definición de rutas
│       ├── WebRoutes.php
│       └── ApiRoutes.php
├── public/                # Archivos públicos
│   ├── index.php          # Front Controller
│   ├── css/               # Estilos CSS
│   ├── js/                # JavaScript
│   └── images/            # Imágenes
├── resources/views/       # Vistas (templates)
│   ├── layouts/           # Layouts base
│   ├── modules/           # Vistas por módulo
│   └── errors/            # Páginas de error
├── database/              # Base de datos
│   ├── migrations/        # Migraciones
│   ├── seeds/             # Datos de prueba
│   └── schema.sql         # Esquema completo
└── tests/                 # Pruebas
    ├── Unit/              # Pruebas unitarias
    └── Integration/       # Pruebas de integración
```

## 🔄 Flujo de Datos

### 1. Petición HTTP
```
Usuario → Front Controller (public/index.php) → Router
```

### 2. Enrutamiento
```
Router → Controller específico → Método del controlador
```

### 3. Procesamiento
```
Controller → Service → DAO → Database
```

### 4. Respuesta
```
Database → DAO → Service → Controller → View → Usuario
```

## 🎯 Componentes Principales

### Controladores
- **BaseController**: Funcionalidades comunes
- **HomeController**: Página principal
- **UsuarioController**: Gestión de usuarios

### Servicios
- **BaseService**: Lógica común de servicios
- **UsuarioService**: Lógica de negocio de usuarios

### Modelos
- **BaseModel**: Funcionalidades base de modelos
- **Usuario**: Modelo de usuario

### DAOs
- **BaseDAO**: Acceso base a datos
- **UsuarioDAO**: Acceso específico a usuarios
```

## 📖 Estándares de Escritura

### 1. Formato Markdown

#### Encabezados
```markdown
# Título Principal (H1)
## Sección Principal (H2)
### Subsección (H3)
#### Detalle (H4)
```

#### Listas
```markdown
- Elemento de lista
- Otro elemento
  - Subelemento
  - Otro subelemento

1. Elemento numerado
2. Otro elemento numerado
```

#### Código
```markdown
`código inline`

```php
// Bloque de código PHP
class Ejemplo {
    public function metodo() {
        return 'ejemplo';
    }
}
```

#### Enlaces
```markdown
[Texto del enlace](URL)
[Enlace interno](ruta/archivo.md)
```

#### Imágenes
```markdown
![Texto alternativo](ruta/imagen.png)
```

### 2. Convenciones de Nomenclatura

#### Archivos de Documentación
- **MAYÚSCULAS** para archivos principales
- **snake_case** para archivos específicos
- **.md** extensión para Markdown

#### Ejemplos:
- `README.md`
- `API_ENDPOINTS.md`
- `guia_desarrollo.md`
- `ejemplos_codigo.md`

### 3. Estructura de Secciones

#### Sección Estándar
```markdown
## 🎯 Título de Sección

### Descripción
Breve descripción de la sección.

### Características
- Característica 1
- Característica 2
- Característica 3

### Ejemplo
```php
// Código de ejemplo
$ejemplo = new Ejemplo();
```

### Notas
Información adicional o consideraciones importantes.
```

## 🔄 Mantenimiento de Documentación

### 1. Proceso de Actualización

#### Checklist de Actualización
- [ ] Revisar cambios en el código
- [ ] Identificar documentación afectada
- [ ] Actualizar secciones relevantes
- [ ] Verificar ejemplos de código
- [ ] Revisar enlaces y referencias
- [ ] Actualizar fecha de modificación
- [ ] Probar ejemplos de código

#### Frecuencia de Actualización
- **Con cada release**: Documentación principal
- **Con cada feature**: Documentación específica
- **Mensualmente**: Revisión general
- **Trimestralmente**: Auditoría completa

### 2. Herramientas de Documentación

#### Generación Automática
```bash
# Generar documentación de API con Swagger
composer require zircote/swagger-php
php vendor/bin/openapi app/ -o docs/api/

# Generar documentación de código con PHPDoc
composer require phpdocumentor/phpdocumentor
php vendor/bin/phpdoc -d app/ -t docs/code/
```

#### Validación de Markdown
```bash
# Instalar validador de Markdown
npm install -g markdownlint-cli

# Validar archivos Markdown
markdownlint _Documentacion/*.md
```

### 3. Automatización

#### Script de Actualización
```bash
#!/bin/bash
# update-docs.sh

echo "🔄 Actualizando documentación..."

# Generar documentación de API
echo "📝 Generando documentación de API..."
php vendor/bin/openapi app/ -o docs/api/

# Validar Markdown
echo "✅ Validando Markdown..."
markdownlint _Documentacion/*.md

# Actualizar fecha de modificación
echo "📅 Actualizando fechas..."
find _Documentacion -name "*.md" -exec sed -i "s/Última actualización:.*/Última actualización: $(date '+%B %Y')/" {} \;

echo "✅ Documentación actualizada exitosamente"
```

#### GitHub Actions
```yaml
name: Update Documentation

on:
  push:
    branches: [ main ]
    paths: [ 'app/**', 'resources/**' ]

jobs:
  update-docs:
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v2
      - name: Setup PHP
        uses: shivammathur/setup-php@v2
        with:
          php-version: '8.2'
      - name: Install dependencies
        run: composer install
      - name: Generate API docs
        run: php vendor/bin/openapi app/ -o docs/api/
      - name: Validate Markdown
        run: |
          npm install -g markdownlint-cli
          markdownlint _Documentacion/*.md
      - name: Commit changes
        run: |
          git config --local user.email "action@github.com"
          git config --local user.name "GitHub Action"
          git add docs/
          git commit -m "Update documentation" || exit 0
          git push
```

## 📊 Métricas de Documentación

### 1. Métricas de Calidad

#### Cobertura de Documentación
- Porcentaje de clases documentadas
- Porcentaje de métodos documentados
- Porcentaje de endpoints documentados

#### Métricas de Uso
- Páginas más visitadas
- Tiempo de lectura
- Búsquedas más frecuentes

#### Métricas de Mantenimiento
- Frecuencia de actualizaciones
- Tiempo de respuesta a cambios
- Errores en documentación

### 2. Herramientas de Análisis

#### Análisis de Enlaces
```bash
# Verificar enlaces rotos
npm install -g markdown-link-check
markdown-link-check _Documentacion/*.md
```

#### Análisis de Legibilidad
```bash
# Instalar analizador de legibilidad
pip install textstat

# Analizar legibilidad
python -c "
import textstat
with open('README.md', 'r') as f:
    content = f.read()
    print(f'Flesch Reading Ease: {textstat.flesch_reading_ease(content)}')
    print(f'Flesch-Kincaid Grade: {textstat.flesch_kincaid_grade(content)}')
"
```

## 🎯 Mejores Prácticas

### 1. Escritura Efectiva

#### Principios de Redacción
- **Claridad**: Usar lenguaje simple y directo
- **Concisión**: Ir al grano, evitar redundancias
- **Consistencia**: Mantener formato y estilo uniforme
- **Completitud**: Cubrir todos los aspectos necesarios

#### Estructura de Párrafos
- **Una idea por párrafo**
- **Oración principal al inicio**
- **Detalles y ejemplos después**
- **Transición clara entre párrafos**

### 2. Ejemplos de Código

#### Características de Buenos Ejemplos
- **Completos**: Código que funciona sin modificación
- **Relevantes**: Relacionados con el contexto
- **Actualizados**: Reflejan la versión actual
- **Comentados**: Explicaciones claras

#### Formato de Ejemplos
```php
<?php
/**
 * Ejemplo: Crear usuario
 * 
 * Este ejemplo muestra cómo crear un nuevo usuario
 * en el sistema usando el servicio correspondiente.
 */

// 1. Crear instancia del servicio
$usuarioService = new UsuarioService();

// 2. Preparar datos del usuario
$datosUsuario = [
    'nombre' => 'Juan Pérez',
    'email' => 'juan@ejemplo.com',
    'password' => 'password123'
];

// 3. Crear usuario
try {
    $usuario = $usuarioService->crear($datosUsuario);
    echo "Usuario creado con ID: " . $usuario->getId();
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
```

### 3. Documentación de API

#### Estructura de Endpoint
```markdown
### POST /usuarios
Crear un nuevo usuario en el sistema.

**Descripción**: Este endpoint permite crear un nuevo usuario con los datos proporcionados.

**Autenticación**: Requerida (Bearer Token)

**Parámetros de Request:**
| Campo | Tipo | Requerido | Descripción |
|-------|------|-----------|-------------|
| nombre | string | Sí | Nombre completo del usuario |
| email | string | Sí | Email único del usuario |
| password | string | Sí | Contraseña (mín. 8 caracteres) |
| rol | string | No | Rol del usuario (default: 'usuario') |

**Ejemplo de Request:**
```json
{
    "nombre": "Juan Pérez",
    "email": "juan@ejemplo.com",
    "password": "password123",
    "rol": "usuario"
}
```

**Respuestas:**

**200 - Usuario creado exitosamente:**
```json
{
    "success": true,
    "message": "Usuario creado exitosamente",
    "data": {
        "id": 1,
        "nombre": "Juan Pérez",
        "email": "juan@ejemplo.com",
        "rol": "usuario",
        "created_at": "2025-01-01 10:00:00"
    }
}
```

**400 - Error de validación:**
```json
{
    "success": false,
    "message": "Errores de validación",
    "errors": {
        "email": "El email ya está registrado",
        "password": "La contraseña debe tener al menos 8 caracteres"
    }
}
```

**Códigos de Error:**
- `400` - Datos de entrada inválidos
- `401` - No autenticado
- `403` - Sin permisos
- `500` - Error interno del servidor
```

## 📋 Checklist de Documentación

### ✅ Documentación Inicial
- [ ] README.md completo
- [ ] Estructura de proyecto documentada
- [ ] API endpoints documentados
- [ ] Guía de instalación
- [ ] Guía de configuración

### ✅ Documentación de Desarrollo
- [ ] Guía para desarrolladores
- [ ] Estándares de código
- [ ] Plantillas y ejemplos
- [ ] Proceso de contribución
- [ ] Guía de testing

### ✅ Documentación de Usuario
- [ ] Guía de usuario
- [ ] Tutoriales paso a paso
- [ ] FAQ (Preguntas frecuentes)
- [ ] Guía de troubleshooting
- [ ] Videos o screenshots

### ✅ Documentación Técnica
- [ ] Arquitectura del sistema
- [ ] Diagramas de flujo
- [ ] Especificaciones técnicas
- [ ] Guía de despliegue
- [ ] Guía de mantenimiento

### ✅ Mantenimiento
- [ ] Proceso de actualización definido
- [ ] Herramientas de validación configuradas
- [ ] Automatización implementada
- [ ] Métricas de calidad establecidas
- [ ] Revisión periódica programada

---

**Recuerda**: La documentación es tan importante como el código. Invierte tiempo en mantenerla actualizada y útil para todos los usuarios del proyecto.
