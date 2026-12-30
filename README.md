<div align="center">

# 💬 Plataforma WhatsApp Cajasan

### Toda la conversación de tu empresa en un solo lugar: chat en vivo, campañas, plantillas y robots inteligentes sobre la API oficial de WhatsApp Cloud.

[![PHP](https://img.shields.io/badge/PHP-8.x-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://www.php.net/)
[![MySQL](https://img.shields.io/badge/MySQL-8.x-4479A1?style=for-the-badge&logo=mysql&logoColor=white)](https://www.mysql.com/)
[![JavaScript](https://img.shields.io/badge/JavaScript-Vanilla-F7DF1E?style=for-the-badge&logo=javascript&logoColor=black)](https://developer.mozilla.org/es/docs/Web/JavaScript)
[![WhatsApp Cloud API](https://img.shields.io/badge/WhatsApp%20Cloud%20API-v25.0-25D366?style=for-the-badge&logo=whatsapp&logoColor=white)](https://developers.facebook.com/docs/whatsapp/cloud-api)
[![Responsive](https://img.shields.io/badge/Dise%C3%B1o-Responsive-0ea5e9?style=for-the-badge&logo=googlechrome&logoColor=white)]()
[![Estado](https://img.shields.io/badge/Estado-Producci%C3%B3n-198754?style=for-the-badge)]()

**Desarrollado por [David Ortiz Agencia](https://github.com/soydavidortiz)**

</div>

---

## 🚀 ¿Qué es?

**Plataforma WhatsApp Cajasan** es un panel administrativo completo (web) para gestionar la comunicación de una empresa con sus clientes y afiliados a través de **WhatsApp Business Cloud API** (Meta). No usa automatizaciones frágiles de navegador ni librerías no oficiales: se conecta directo a la API oficial mediante *webhooks*, colas de mensajes y servicios propios en PHP + MySQL.

En una sola interfaz, un equipo puede:

- 💬 Atender conversaciones en tiempo real desde un **chat compartido** con notas internas, adjuntos y asignación a asesores.
- 🧠 Automatizar respuestas con un **Robot** entrenado con el conocimiento del negocio, flujos visuales y preguntas frecuentes.
- 📢 Lanzar **envíos masivos** segmentados usando **plantillas aprobadas** por Meta.
- 📇 Administrar **contactos, etiquetas, grupos y embudos** comerciales.
- 📊 Medir la operación con **reportes, historial de conversaciones y exportación a Excel**.
- 👥 Controlar **equipo, roles, áreas y permisos** por módulo.

> **Idea clave:** una operación de atención y ventas por WhatsApp, ordenada, medible y con automatización con supervisión humana.

---

## ✨ Módulos y funcionalidades

| Módulo | Qué hace |
| --- | --- |
| 💬 **Chat en vivo** | Bandeja de entrada con conversaciones 1 a 1, envío y recepción de texto, imágenes, videos, audios, documentos y stickers. Historial, búsqueda, filtros y notificaciones. |
| 📇 **Contactos** | CRUD de contactos con teléfono, etiquetas y notas. Importación y exportación, selección múltiple y creación de grupos. |
| 🧾 **Plantillas** | Gestión de *message templates* de Meta: creación, edición en vivo, vista previa, carga de medios de cabecera, categorías y estado de aprobación. Envío de plantillas desde el chat. |
| 🚀 **Envíos masivos** | Campañas segmentadas con plantillas aprobadas, selección de contactos por etiqueta o grupo, control de cola, pausa/reanudación y seguimiento de entregas. |
| 🤖 **Robots** | Constructor de **flujos visuales** (texto, imagen, video, documento, menús), **entrenamiento** con pares pregunta–respuesta, **preguntas pendientes** para revisión humana, **historial** de conversaciones del bot y **transferencia a asesores** por área. |
| 📈 **Reportes** | Métricas de mensajes enviados, entregados, leídos y respondidos, actividad por asesor, uso de plantillas y comportamiento del bot. |
| 🧩 **Embudos** | Seguimiento del recorrido del contacto por etapas comerciales. |
| 👥 **Equipo** | Usuarios, roles, áreas de atención, permisos por módulo (`chat`, `contactos`, `plantillas`, `robots`) y control de sesiones. |
| 🗄️ **Exportar BD** | Respaldo de tablas seleccionadas en SQL y utilidades de exportación (solo administradores). |
| 🔐 **Autenticación** | Login y registro con contraseñas cifradas (`bcrypt`), sesiones PHP y verificación de permisos en cada endpoint. |
| 🖼️ **Proxy de medios** | Descarga segura de archivos multimedia de WhatsApp con token del servidor, sin exponer credenciales al navegador. |
| 📱 **Experiencia PWA** | El chat incluye manifest, service worker y página offline para una experiencia tipo aplicación instalable. |

### 🆕 Novedades destacadas del Robot

- ✅ **Entrenamiento** paginado y con buscador en vivo.
- ✅ **Historial** con búsqueda por teléfono, pregunta, respuesta, tipo y fecha, paginación de 10 registros y **exportación a Excel**.
- ✅ **Pendientes** con búsqueda, paginación y exportación a Excel; contador global de preguntas sin resolver.
- ✅ **Deduplicación inteligente**: el historial actualiza la fila existente en lugar de duplicarla y las preguntas repetidas se agrupan por teléfono + pregunta normalizada sumando intentos.

---

## 🏗️ Arquitectura

```mermaid
flowchart LR
    U["👤 Usuarios<br/>(navegador)"] --> F["🖥️ Frontend<br/>PHP + HTML/CSS/JS"]
    F -->|fetch API| A["⚙️ API REST<br/>backend/routes/api.php"]
    A --> S["🧠 Servicios y controladores<br/>Robot · Mensajes · Plantillas · Grupos"]
    S --> DB[("🗄️ MySQL")]
    W["📲 WhatsApp Cloud API<br/>(Meta)"] -->|webhook| H["🔔 backend/webhook.php"]
    H --> S
    H --> Q["📤 Cola de mensajes"]
    Q --> W
    A --> W
    W -->|media| P["🖼️ media-proxy.php"]
    P --> F
```

**Flujo típico de un mensaje entrante:**

1. El cliente escribe al WhatsApp de la empresa.
2. Meta envía el evento al **webhook** (`backend/webhook.php`).
3. El sistema guarda el mensaje, detecta si hay un **flujo activo**, consulta el **robot** (entrenamiento + preguntas frecuentes) o lo enruta a un **asesor** según área/handoff.
4. Si el bot no sabe responder, registra la **pregunta pendiente** para que el equipo la responda y la convierta en nuevo entrenamiento.
5. La respuesta sale por la **Cloud API** con seguimiento de estado.

---

## 🛠️ Stack tecnológico

- **Backend:** PHP 8+ nativo (sin framework), PDO con consultas preparadas, arquitectura por capas (`routes`, `controllers`, `services`, `models`, `src`).
- **Base de datos:** MySQL / MariaDB con migraciones SQL versionadas.
- **Frontend:** HTML5, CSS3 y JavaScript vanilla modular por sección; sin build step.
- **Integración:** WhatsApp Business Cloud API (Graph API `v25.0`), webhooks, plantillas y multimedia.
- **Seguridad:** `password_hash` (bcrypt), sesiones, control de roles/permisos, validación de webhooks, CORS configurable, variables de entorno.
- **Extras:** Service Worker + PWA para el chat, exportación `.xls` compatible con Excel, descarga de respaldos SQL.

---

## 📂 Estructura del proyecto

```text
whatsapp-cajasan/
├── index.html                  # Landing pública de la plataforma
├── assets/                     # Recursos de la landing (CSS, JS, imágenes)
├── backend/
│   ├── routes/                 # Router principal de la API (api.php) y endpoints heredados
│   ├── controllers/            # Controladores: Auth, Contact, Message, Robot, Template, Group
│   ├── services/               # Lógica de negocio: Robot, Mensajes, WhatsApp, Grupos, Plantillas
│   ├── models/                 # Acceso a datos
│   ├── queues/                 # Servicio de cola de mensajes
│   ├── src/                    # Auth, ConfigManager
│   ├── config/                 # Carga de entorno, DB y configuración de WhatsApp
│   ├── database/               # Migraciones y seeds
│   ├── utils/                  # Seguridad y parser de plantillas
│   ├── webhook.php             # Webhook de WhatsApp Cloud API
│   ├── media-proxy.php         # Proxy autenticado de medios
│   └── .env.example            # Variables de entorno de ejemplo (sin credenciales)
└── frontend/
    ├── dashboard.php           # Shell del panel (sidebar + secciones)
    ├── login.php / register.php
    ├── sections/               # Secciones del panel: chat, contactos, plantillas, robots…
    ├── chat/                   # Chat en vivo + PWA
    ├── contacts/ · templates/ · robots/ · reports/ · equipo/
    └── assets/                 # Estilos e imágenes del panel
```

> 🔒 **Nota:** este repositorio es una **variante pública de demostración**. Los archivos con credenciales reales (`.env`, configuración con tokens, respaldos SQL y medios subidos por usuarios) **no se incluyen**; en su lugar encontrarás `.env.example`.

---

## ⚡ Puesta en marcha local

### Requisitos

- PHP **8.1+** con extensiones `pdo_mysql`, `curl`, `mbstring`, `openssl`, `json`
- MySQL **8** o MariaDB **10.5+**
- Apache/Nginx (XAMPP, WAMP, Laragon o similar)

### Pasos

```bash
# 1. Clonar el repositorio
git clone https://github.com/soydavidortiz/whatsapp-cajasan.git
cd whatsapp-cajasan

# 2. Crear tu archivo de entorno a partir del ejemplo
cp backend/.env.example backend/.env
# Edita backend/.env con tus credenciales de base de datos y de WhatsApp Cloud API

# 3. Crear la base de datos e importar el esquema
mysql -u TU_USUARIO -p -e "CREATE DATABASE whatsapp_cajasan CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
# Ejecuta las migraciones de backend/database/migrations/ en orden

# 4. Levantar el servidor (o usar XAMPP/WAMP)
php -S localhost:8000
```

Abre `http://localhost:8000/frontend/login.php` (o `index.html` para ver la landing) y crea el primer usuario administrador desde el registro.

### Variables de entorno principales (`backend/.env`)

| Variable | Describe |
| --- | --- |
| `DB_HOST` · `DB_NAME` · `DB_USER` · `DB_PASS` | Conexión a MySQL |
| `WHATSAPP_ACCESS_TOKEN` | Token de acceso de la app de Meta / System User |
| `WHATSAPP_VERIFY_TOKEN` | Token de verificación del webhook |
| `PHONE_NUMBER_ID` · `BUSINESS_ACCOUNT_ID` | IDs de la cuenta de WhatsApp Business |
| `APP_ID` · `APP_SECRET` | Credenciales de la aplicación de Meta |
| `WHATSAPP_GRAPH_VERSION` | Versión de Graph API (por defecto `v25.0`) |
| `APP_BASE_URL` · `PUBLIC_BASE_URL` | URLs públicas (vacías = autodetección) |
| `CORS_ALLOWED_ORIGIN` | Origen permitido para la API |
| `APP_ENV` · `DISPLAY_ERRORS` | Entorno y depuración |

### Webhook de WhatsApp

Configura en el panel de Meta la URL pública del webhook (ej. `https://tu-dominio/whatsapp/backend/webhook.php`) con el mismo `WHATSAPP_VERIFY_TOKEN` y suscribe los eventos de mensajes y estados de entrega.

---

## 🔐 Seguridad

- ✅ Credenciales fuera del código: todo se lee de `backend/.env`.
- ✅ Consultas preparadas con PDO para evitar inyección SQL.
- ✅ Contraseñas con `password_hash` (bcrypt) y verificación de sesión en cada request.
- ✅ Permisos por rol y por módulo; acciones sensibles restringidas a administradores.
- ✅ Validación de firma/verificación del webhook de Meta.
- ✅ Proxy de medios autenticado para no exponer tokens.
- ⚠️ **Nunca** subas tu `backend/.env` ni respaldos de base de datos al repositorio.

---

## 🧭 Roadmap

- [ ] Notificaciones en tiempo real con WebSockets.
- [ ] Constructor de flujos con arrastrar y soltar.
- [ ] Métricas avanzadas de embudos y conversión.
- [ ] Internacionalización (ES/EN).
- [ ] Pruebas automatizadas (PHPUnit + Playwright).

---

## 👨‍💻 Autor

<div align="center">

**David Ortiz Agencia**

[![GitHub](https://img.shields.io/badge/GitHub-soydavidortiz-181717?style=for-the-badge&logo=github&logoColor=white)](https://github.com/soydavidortiz)

*Proyecto desarrollado para la operación de atención y comunicación de **Cajasan**.*

</div>

---

<div align="center">
<sub>Hecho con 💚 en Colombia · WhatsApp Cloud API · PHP · MySQL</sub>
</div>
