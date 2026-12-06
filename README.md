# Tablynth

Independent Laravel project for QR table ordering and a shared service timeline.

## Run locally

```powershell
php artisan serve --host=127.0.0.1 --port=8000
```

Run `php artisan staff:create` once to create a staff login. Then open `/menu/07` for a guest, `/kitchen` for the kitchen display, and `/manager` for cash collection and menu availability. The project uses MySQL 8.4 locally. The local app uses the `tablynth` MySQL database. The test suite uses a separate `tablynth_test` MySQL database. Run migrations and seed the sample menu when setting up a new machine.

## Current working slice

Guests submit orders to a shared MySQL database. Prices are calculated on the server. The kitchen and manager screens refresh every five seconds. Kitchen staff advance each ticket through new, preparing, ready, and served. Managers can mark cash paid, toggle dish availability, and create or edit dishes in Menu Studio at `/manager/menu`. The earlier React interface is preserved in `prototype/` as a design reference.

## Before public deployment

This is a local development build. Staff routes and mutation endpoints require a staff login, but fine-grained roles and permissions are not implemented yet. Do not expose it publicly or use it for real payments until those protections, table QR verification, business settings, audit history, and production operations are implemented. The sample menu uses external image and font URLs, so those assets require a connection. Offline menu caching and AI assistance are still planned.

## Stack

Laravel 13, PHP 8.3, MySQL for local development, Blade and browser JavaScript for the first connected slice. The UI can move to Inertia/React as workflows grow. Use a separately secured MySQL instance for production.
