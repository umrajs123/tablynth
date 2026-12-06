# Restaurant OS

A configurable QR ordering and kitchen workflow for cafés, street food vendors, restaurants, and hotel dining.

## Agreed first release

- Guests scan a table QR code and browse the current menu on a phone.
- Guests place orders for cash payment. No online checkout.
- Staff can enter orders for guests.
- Orders appear on manager and kitchen screens with table, items, notes, time, and status.
- Cashiers mark bills paid and print browser-based receipts.
- The latest loaded menu remains visible when a guest loses connectivity. Placing an order requires connectivity and must clearly show whether submission succeeded.
- Managers edit menu items, availability, tables, tax, service charge, currency, and language.
- Guest assistant answers only from restaurant-provided menu and policy data, with clear uncertainty for missing ingredient or allergen information.

## Product decisions

Build a responsive web app/PWA. Use a static client with a small API and database. Cloudflare Workers and D1 are candidate free-tier infrastructure, subject to current quotas. Keep ordering functional when the AI quota is exhausted. Do not promise unlimited free operation. Receipt printing uses the browser initially; dedicated printer integration comes later.

## Core flow

1. Manager configures a location, menu, and tables; prints unique QR codes.
2. Guest scans a table code, selects items and modifiers, and submits an order.
3. API validates prices and availability from the database, saves the order, and returns a confirmation number.
4. Kitchen screen shows new tickets and moves them through accepted, preparing, ready, and served.
5. Cashier calculates the bill from saved order lines and marks cash received.

## Design direction to validate

Guest UI: warm off-white surfaces, restrained deep green, appetizing food photography, clear sans-serif body type, and large touch targets. Staff UI: stronger contrast, dense but legible order cards, status labels plus color, elapsed time, and conspicuous alerts. Final palette and typography require comparison with hospitality products and accessibility checks before implementation.

## Later releases

Reservations, multi-location management, role permissions, advanced tax and language rules, hardware receipt printers, and online payments. Local network ordering during an internet outage is outside the first release.
