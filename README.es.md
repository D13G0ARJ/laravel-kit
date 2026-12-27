# Laravel Kit

[English](README.md)

Punto de partida para sistemas de gestión con Laravel 13, Inertia 3, Vue 3 y TypeScript. Trae lo que todo proyecto necesita y revisiones que fallan cuando el código empieza a estropearse.

![Tabla de usuarios con búsqueda, filtros y paginación](docs/table.png)

## Qué incluye

- **Módulos.** Cada uno trae sus rutas, permisos, entrada de menú, migraciones y pruebas. Añadir uno no toca ningún archivo compartido.
- **Un generador.** `php artisan make:module Products` crea un módulo que funciona: tabla, formulario, permisos y pruebas.
- **Usuarios, roles y auditoría**, más la verificación en dos pasos y las llaves de acceso del starter oficial de Laravel.
- **Formularios protegidos.** Guardan un borrador en el equipo, preguntan antes de perder cambios, dejan en cola los registros nuevos si no hay conexión y nunca crean dos veces el mismo.
- **Un solo componente de tabla**, siempre con paginación, búsqueda, filtros y orden en el servidor.
- **Arquitectura vigilada.** Un controlador gigante, una tabla suelta, código duplicado o un correo real en los datos de prueba hacen fallar la revisión.

![Guardar, descartar o seguir editando](docs/unsaved-changes.png)

La interfaz está en español; el código y las URLs, en inglés.

## Empezar un proyecto

Necesitas PHP 8.4, Composer y Node 22. Pulsa **Use this template** en GitHub, clona tu copia y ejecuta:

```bash
composer setup         # instala, migra, compila y activa la revisión antes de cada commit
composer deps:update   # últimas versiones compatibles, sin vulnerabilidades conocidas
php artisan db:seed    # datos inventados; usuario admin@example.com, contraseña «password»
composer dev
```

Después cambia `APP_NAME` en `.env` y `name` en `composer.json`. No cargues los datos de demostración en un servidor público.

## Crear un módulo

```bash
php artisan make:module Products --label=Productos --singular=Producto
php artisan migrate && php artisan permissions:sync && php artisan wayfinder:generate --with-form
```

Empieza con el campo `name`. [CLAUDE.md](CLAUDE.md) explica dónde va cada pieza, para personas y para agentes de programación.

## Revisiones

| Comando                 | Qué hace                                                                                     |
| ----------------------- | -------------------------------------------------------------------------------------------- |
| `composer check:fast`   | Estilo, tipos y arquitectura. Se ejecuta antes de cada commit                                |
| `composer check`        | Lo anterior, más código duplicado y pruebas                                                  |
| `composer test:browser` | Formularios y tablas en un navegador real. La primera vez: `npx playwright install chromium` |
| `composer deps:update`  | Actualiza, busca vulnerabilidades y pasa las revisiones; si algo falla, vuelve atrás         |

GitHub lo ejecuta todo en cada subida y cada lunes, y Dependabot propone las actualizaciones.

## Límites que conviene conocer

- El botón **Atrás** del navegador no pregunta antes de salir de un formulario. El borrador se recupera al volver a abrirlo.
- Al cerrar la pestaña sale el aviso propio del navegador, que no admite botones personalizados.
- Una página abierta aguanta un corte de conexión, pero la app no se puede abrir sin internet: no es una PWA.
- Las ediciones no quedan en cola sin conexión, solo como borrador, para que un cambio viejo no pise otro más nuevo.
- Los borradores quedan en el navegador hasta siete días, sin cifrar. Pon los campos secretos en `sensitive`.
- Cualquiera puede registrarse, sin permisos. En un sistema privado, quita `Features::registration()` en `config/fortify.php` y borra `pages/auth/Register.vue` y el enlace de `Login.vue`.

## Licencia

[MIT](LICENSE)
