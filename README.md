# Tablynth

Independent Laravel project for QR table ordering and a shared service timeline.

## Run locally

```powershell
php artisan serve --host=127.0.0.1 --port=8000
```

Run `php artisan staff:create` once to create a staff login. Then open `/menu/07` for a guest, `/kitchen` for the kitchen display, and `/manager` for cash collection and menu availability. The project uses SQLite by default. Run `php artisan migrate` to initialize another local database; run `php artisan db:seed --class=RestaurantSeeder` once to load the sample menu.

## Current working slice

Guests submit orders to a shared SQLite database. Prices are calculated on the server. The kitchen and manager screens refresh every five seconds. Kitchen staff advance each ticket through new, preparing, ready, and served. Managers can mark cash paid and toggle dish availability. The earlier React interface is preserved in `prototype/` as a design reference.

## Before public deployment

This is a local development build. Staff routes and mutation endpoints require a staff login, but fine-grained roles and permissions are not implemented yet. Do not expose it publicly or use it for real payments until those protections, table QR verification, business settings, audit history, and production operations are implemented. The sample menu uses external image and font URLs, so those assets require a connection. Offline menu caching and AI assistance are still planned.

## Stack

Laravel 13, PHP 8.3, SQLite for local development, Blade and browser JavaScript for the first connected slice. The UI can move to Inertia/React as workflows grow. MySQL can replace SQLite for a production deployment.


