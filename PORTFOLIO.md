# ai-kit-filament — el panel de administración de ai-kit

> Ficha de portafolio. Documentación de uso: [`README.md`](README.md) · Guía de desarrollo: [`DEVELOPMENT.md`](DEVELOPMENT.md)

## Qué es

El panel Filament v5 de la suite ai-kit: gestión no-code de bases de conocimiento y documentos, ingesta de ficheros y URLs, inspección de los fragmentos indexados, lectura de conversaciones con el uso de tokens, demo en vivo del chat y un dashboard de analítica.

- **Paquete**: `freddymx/ai-kit-filament` (MIT) en Packagist
- **Versión actual**: v0.6.1
- **Stack**: PHP 8.5+, Laravel 12 o 13, Filament v5.12.1, Livewire 4
- **Depende de**: `freddymx/ai-kit-core ^0.6` y `freddymx/ai-kit-ui-livewire ^0.6`
- **Commits**: 36 (22 jul – 12 dic 2026)

## El problema que resuelve

El pipeline RAG es fácil de montar en código y fácil de dejar inaccesible para quien no programa. Sin panel, un cliente no puede crear su base de conocimiento, subir su PDF, ver si se ha indexado bien ni comprobar cuánto le está costando los tokens.

Este paquete entrega ese "no-code" completo con **una sola línea** en el panel de la aplicación:

```php
->plugin(AiKitPlugin::make())
```

El integrador **no escribe controllers ni Blade**. Todo aparece bajo el grupo de navegación *AI Kit*.

## Funcionalidad

- **Collections**: recurso CRUD con los **Documents gestionados en línea** (relation manager): subir `pdf`, `txt`, `md`, `html`, `.docx`, `.xlsx`; **añadir desde URL** (con la guarda SSRF del core); **ver los fragmentos** indexados de cada documento; reindexar y borrar; insignia de estado (`pending` / `processing` / `indexed` / `failed`) y número de fragmentos.
- **Conversations**: visor de hilos con **tokens totales (entrada/salida) por conversación** y **tokens por mensaje**. Se pueden borrar —por fila o en selección múltiple, ambas con confirmación— y el borrado arrastra los mensajes.
- **Playground**: página de demo con el chat en vivo **embebiendo el componente del paquete de interfaz** (`<livewire:ai-kit.chat :collection-selector="true">`), sin reimplementar el chat ni su selector. Al cambiar de base se reinicia la conversación.
- **Dashboard de analítica** propio (no el del panel): documentos indexados, fragmentos, conversaciones de la semana, **tokens de 30 días**, **coste estimado de 30 días** y gráfico apilado de tokens de prompt vs. completión por día. Abajo, una tabla de **versiones de la suite** leída de la API de runtime de Composer (PHP, Laravel, Filament y paquetes ai-kit instalados).
- **Página AI Settings**: edita la fila de `ai_kit_settings` —proveedor y modelo de chat, proveedor, modelo y **dimensiones** de embeddings—, y aplica los cambios a la configuración en el acto. Con multi-tenancy activo edita la fila del tenant en curso; si no hay tenant establecido, la página avisa en lugar de escribir en la fila equivocada.
- **Proveedor local**: sección condicional cuando el proveedor es `local`: driver (`openai-compatible` u `ollama`), URL, **clave cifrada** (campo enmascarado que, en blanco, conserva la clave actual), modelo de chat, modelo de embeddings y sus dimensiones. Con **descubrimiento de modelos locales**: consulta `/v1/models` o `/api/tags` con timeout de 5 s que **nunca lanza**, y si falla ofrece la entrada manual.
- **API Keys**: recurso para las credenciales de la API RAG, con nombre, colecciones permitidas y expiración. El token se muestra **una sola vez**; se puede rotar o revocar. La tabla muestra prefijo, estado, último uso y expiración.

## Calidad

- **44 tests / 262 aserciones** (Pest 5 + Testbench), **verificados en verde el 13 de diciembre de 2026**.
- Cobertura: registro del plugin y navegación, la página de ajustes (incluido el caso multi-tenant), el recurso de claves, el borrado de conversaciones y la detección de versiones.

## Detalles que cuentan en una entrevista

- **El panel se apoya en la interfaz real, no en una copia.** El Playground usa el componente Livewire del paquete hermano. Eso obliga a que el selector de base de conocimiento sea una capacidad *del componente*, y no un `<select>` suelto en la página: se resolvió subiendo la capacidad al core y dejando que el Playground solo la habilite. Un detalle de arquitectura de interfaz resuelto en la capa correcta.
- **El permiso vive en el panel, no en el código.** La gestión de claves se expone solo con la bandera `features.api` y detrás de la autorización opcional `manage-ai-kit-api-keys`. Las conversaciones no se pueden crear (`canCreate()` es `false`) pero sí borrarse, y el borrado exige confirmación.
- **El mínimo de Filament se subió a propósito.** La versión mínima pasó a `^5.12.1` por los avisos de seguridad de 5.12.0 y anteriores, que incluían un bypass de autorización en acciones montadas. Decisión de seguridad tomada como parte del trabajo, no como reacción tardía.
- **El dashboard se documenta a sí mismo.** La tabla de versiones lee la API de runtime de Composer en lugar de mantener una lista escrita a mano: lo que ves en pantalla es lo que hay instalado.

## Para el currículum

> **ai-kit-filament** —panel de administración Filament v5 para una suite RAG en Laravel, publicado en Packagist (MIT)—: gestión no-code de bases de conocimiento y documentos con ingesta de ficheros y URLs e inspección de fragmentos indexados, visor de conversaciones con uso de tokens, playground que embebe el chat real del paquete de interfaz, dashboard con tokens y coste estimado, y página de configuración de proveedores con descubrimiento de modelos locales y soporte multi-tenant. 44 tests.

## Límites honestos

- Es un panel de operación y demostración, no una herramienta de autoría: no hay edición del contenido de los fragmentos ni reconstrucción del corpus.
- El dashboard usa los precios por defecto para estimar coste; con proveedores locales el coste estimado es cero, lo cual es correcto pero poco informativo.
- La sección de proveedor local solo aparece si se elige el proveedor `local`; el descubrimiento de modelos consulta el servidor del usuario y, si no responde, no bloquea el guardado.
- Multi-tenancy en el panel exige que el panel establezca el tenant antes de renderizar la página de ajustes.

## Ficha técnica

| | |
| --- | --- |
| Paquete | `freddymx/ai-kit-filament` (MIT) |
| Versión | v0.6.1 |
| Requisitos | PHP 8.5+, Laravel 12 | 13, Filament v5.12.1 |
| Dependencias | `freddymx/ai-kit-core ^0.6`, `freddymx/ai-kit-ui-livewire ^0.6` |
| Tests | 44 tests / 262 aserciones |
| Commits | 36 |
| Volumen | ~3.000 líneas |
