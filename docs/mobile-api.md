# Domestic Services — Mobile API (Flutter)

This document matches the **implemented** Laravel 13 API under `routes/api.php`, Sanctum bearer tokens, and the `App\Http\Controllers\Api\V1` layer.

---

## Base URL

All API routes are prefixed with:

```text
{APP_URL}/api/v1
```

- **`APP_URL`** must be the public origin of your Laravel app (scheme + host + port if any), **no trailing slash**.
- Example: `https://api.example.com` → requests go to `https://api.example.com/api/v1/...`.

Postman / Flutter should store this as a single variable (e.g. `base_url` = `http://127.0.0.1:8000` in local dev).

---

## Authentication (Laravel Sanctum)

1. **Register** (`POST /api/v1/auth/register/customer` or `.../register/artisan`) **or** **Login** (`POST /api/v1/auth/login`).
2. Response `data.token` is a **plain-text personal access token** (show once). Send it on every protected request:

```http
Authorization: Bearer {token}
Accept: application/json
```

3. **Logout** (`POST /api/v1/auth/logout`) revokes **only** the current token. **Logout all** (`POST /api/v1/auth/logout-all`) revokes every token for that user.

### Who can use the mobile API

- **`customer`** and **`artisan`** roles only.
- **`admin`** / **`support`** receive **403** on login and on any authenticated route (`mobile.app` middleware).
- Users with **`account_status` ≠ `active`** cannot log in (422 validation-style response from login).

### Login body

Send **`email` OR `phone`** (not both required; `required_without` the other), plus **`password`**. Optional: **`device_name`** (stored as the Sanctum token name).

---

## Customer vs artisan flows

| Aspect | Customer | Artisan |
|--------|----------|---------|
| Prefix | `/api/v1/customer/...` | `/api/v1/artisan/...` |
| Middleware | `role:customer` | `role:artisan` |
| Orders | Create, list own, cancel (rules), attachments, reviews | Lists (incoming/assigned/active/completed), accept/reject/start/complete |
| Profile | `GET/PATCH /api/v1/auth/profile` (user) | `GET/PATCH /api/v1/artisan/profile` (ArtisanProfile + categories) + uploads |
| Support | `/api/v1/customer/support/...` | `/api/v1/artisan/support/...` (same controller, scoped by `user_id`) |

**Shared (any authenticated mobile user):**  
`auth/logout`, `auth/logout-all`, `auth/me`, `auth/profile` (user account), **`/api/v1/notifications/*`**.

**Public (no token):**  
`GET /categories`, `GET /categories/{id}`, `GET /artisans`, `GET /artisans/nearby`, `GET /artisans/top-rated`, `GET /artisans/{artisanProfile}`.

---

## Route groups (summary)

| Group | Auth | Path prefix |
|-------|------|-------------|
| Auth (throttle `api-auth`) | No | `/api/v1/auth/register/*`, `/api/v1/auth/login` |
| Discovery | No | `/api/v1/categories`, `/api/v1/artisans` |
| Mobile auth | Bearer + `mobile.app` + `api` | `/api/v1/auth/logout*`, `auth/me`, `auth/profile`, `notifications/*` |
| Customer | Bearer + `mobile.app` + `role:customer` | `/api/v1/customer/*` |
| Artisan | Bearer + `mobile.app` + `role:artisan` | `/api/v1/artisan/*` |

---

## Standard success response

Successful JSON responses use this envelope (keys with `null` may be omitted):

```json
{
  "message": "OK",
  "data": { },
  "meta": { }
}
```

- **`message`**: Human-readable string.
- **`data`**: Single resource object, array of items, or `null` (e.g. logout).
- **`meta`**: Present mainly for **pagination** (and artisan reviews list may merge extra keys into `meta`).

**HTTP status:** `200` OK, `201` Created (register, create order, create review, create ticket message, upload attachments, etc.).

---

## Pagination

When lists are paginated, **`data`** is an array of items and **`meta`** includes:

| Field | Meaning |
|-------|---------|
| `current_page` | Current page number |
| `last_page` | Last page number |
| `per_page` | Page size |
| `total` | Total rows |

Optional query **`per_page`** is supported on many list endpoints (see Form Requests / controllers for max values).

**Artisan reviews** (`GET /api/v1/artisan/reviews`): `meta` may also include **`summary`** (`average_rating`, `completed_orders_count`) from the API implementation.

---

## Validation errors (422)

Laravel returns a JSON body similar to:

```json
{
  "message": "The given data was invalid.",
  "errors": {
    "email": ["The email has already been taken."]
  }
}
```

The API is configured to prefer JSON for `api/*` routes when appropriate. Flutter should read **`errors`** as `Map<String, List<String>>` (or equivalent).

---

## Auth / permission errors

| Code | Typical cause |
|------|----------------|
| **401** | Missing/invalid/expired Bearer token (`auth:sanctum`). |
| **403** | Staff user on mobile route, wrong role (customer hitting `/artisan/...`), policy denial, artisan not approved for order routes, etc. |
| **404** | Model not found or inactive category / non-approved artisan profile on public detail. |
| **422** | Validation failed (body/query). |
| **429** | Rate limit: `api-auth` (register/login) or `api` (general). |

Login returns **403** (not 401) for **staff** accounts with message like *Staff accounts must use the admin panel.*

---

## File uploads

### Storage and URLs

- Uploads use the **`public`** disk unless otherwise stored; URLs in JSON are built with `Storage::disk('public')->url(...)`.
- Run **`php artisan storage:link`** so `/storage/...` is reachable.
- Set **`FILESYSTEM_DISK=public`** in production if you rely on local public disk; or configure S3 and ensure the app writes the same disk consistently.

### Order images

- **POST** `/api/v1/customer/orders/{order}/attachments`
- **multipart/form-data**; field **`images[]`** (repeat for multiple files, max 10).
- Each file: **image**, max **5120 KB**.
- Allowed only while order status is **`pending`** or **`accepted`**.

### Artisan proofs / profile image

| Endpoint | Field | Rules |
|----------|-------|--------|
| `POST .../profile/upload/profile-image` | `file` | **image**, max **5120 KB** |
| `POST .../profile/upload/id-proof` | `file` | **jpg, jpeg, png, webp, pdf**, max **10240 KB** |
| `POST .../profile/upload/profession-proof` | `file` | same as id-proof |

---

## Endpoints (reference)

> Replace `{id}` with numeric IDs unless noted. **Notification** `id` is a **UUID** string.

### Auth (no bearer unless noted)

| Method | Path | Body / notes |
|--------|------|----------------|
| POST | `/api/v1/auth/register/customer` | `name`, `email`, `phone?`, `password`, `password_confirmation`, `device_name?` |
| POST | `/api/v1/auth/register/artisan` | Same + `specialty_title?`, `bio?`, `category_ids?[]`, `device_name?` |
| POST | `/api/v1/auth/login` | `email` **or** `phone`, `password`, `device_name?` |
| POST | `/api/v1/auth/logout` | Bearer |
| POST | `/api/v1/auth/logout-all` | Bearer |
| GET | `/api/v1/auth/me` | Bearer |
| PATCH | `/api/v1/auth/profile` | Bearer; partial: `name?`, `email?`, `phone?`, `password?` + `password_confirmation` |

### Categories (public)

| Method | Path | Query |
|--------|------|--------|
| GET | `/api/v1/categories` | `q?`, `per_page?` (default 50) |
| GET | `/api/v1/categories/{category}` | Active only; else 404 |

### Artisans (public)

| Method | Path | Query / notes |
|--------|------|----------------|
| GET | `/api/v1/artisans` | `q?`, `category_id?`, `min_rating?`, `sort?` (`rating` \| `completed`), `accepting_only?`, `per_page?` (default 20) |
| GET | `/api/v1/artisans/nearby` | **Required:** `latitude`, `longitude`. Optional: `radius_km` (default 25, max 200), `category_id?`, `per_page?` |
| GET | `/api/v1/artisans/top-rated` | Delegates to list with top-rated behaviour |
| GET | `/api/v1/artisans/{artisanProfile}` | **Approved** profiles only |

### Customer orders (Bearer customer)

| Method | Path | Notes |
|--------|------|--------|
| GET | `/api/v1/customer/orders` | `status?`, `per_page?` |
| POST | `/api/v1/customer/orders` | `service_category_id`, `description`, `artisan_profile_id?`, `title?`, `scheduled_at?`, `address?`, `lat/long?` |
| GET | `/api/v1/customer/orders/{order}` | Owner |
| POST | `/api/v1/customer/orders/{order}/cancel` | JSON: `cancelled_reason?` |
| GET | `/api/v1/customer/orders/{order}/status-logs` | Timeline |
| POST | `/api/v1/customer/orders/{order}/attachments` | multipart `images[]` |

### Artisan profile (Bearer artisan)

| Method | Path | Notes |
|--------|------|--------|
| GET | `/api/v1/artisan/profile` | Self resource incl. approval + proof URLs |
| PATCH | `/api/v1/artisan/profile` | Partial: `specialty_title`, `bio`, `address`, `latitude`, `longitude`, `category_ids[]`, `is_available`, `is_accepting_orders` |
| POST | `/api/v1/artisan/profile/upload/profile-image` | `file` |
| POST | `/api/v1/artisan/profile/upload/id-proof` | `file` |
| POST | `/api/v1/artisan/profile/upload/profession-proof` | `file` |

### Artisan orders (Bearer artisan, **approved** artisan required)

| Method | Path | Body |
|--------|------|--------|
| GET | `/api/v1/artisan/orders/incoming` | `per_page?` |
| GET | `/api/v1/artisan/orders/assigned` | `per_page?` |
| GET | `/api/v1/artisan/orders/active` | `per_page?` |
| GET | `/api/v1/artisan/orders/completed` | `per_page?` |
| GET | `/api/v1/artisan/orders/{order}` | — |
| POST | `/api/v1/artisan/orders/{order}/accept` | No body |
| POST | `/api/v1/artisan/orders/{order}/reject` | No body |
| POST | `/api/v1/artisan/orders/{order}/start` | No body (→ `in_progress`) |
| POST | `/api/v1/artisan/orders/{order}/complete` | JSON: `completion_notes?` |

### Reviews

| Method | Path | Notes |
|--------|------|--------|
| POST | `/api/v1/customer/orders/{order}/reviews` | Customer; `rating` 1–5, `comment?` |
| GET | `/api/v1/customer/reviews` | Customer’s submitted reviews |
| GET | `/api/v1/artisan/reviews` | Reviews **received** by artisan (approved artisan) |

### Notifications (Bearer)

| Method | Path | Notes |
|--------|------|--------|
| GET | `/api/v1/notifications` | `per_page?` (default 30) |
| GET | `/api/v1/notifications/unread-count` | `data.unread_count` |
| POST | `/api/v1/notifications/{id}/read` | `{id}` = UUID |
| POST | `/api/v1/notifications/read-all` | — |

### Support

**Customer** — prefix `/api/v1/customer/support/...`  
**Artisan** — prefix `/api/v1/artisan/support/...`

| Method | Path | Body |
|--------|------|--------|
| POST | `.../tickets` | `subject`, `message`, `related_order_id?` (must be customer’s order or artisan’s assigned order) |
| GET | `.../tickets` | Paginated |
| GET | `.../tickets/{ticket}` | Owner |
| GET | `.../tickets/{ticket}/messages` | **Internal** staff messages excluded |
| POST | `.../tickets/{ticket}/messages` | `{ "message": "..." }` — not when ticket is **closed** |

---

## Business rules

### Order statuses

Enum values used in API JSON: **`pending`**, **`accepted`**, **`in_progress`**, **`completed`**, **`cancelled`**, **`disputed`**.

**Customer cancel:** allowed only for **`pending`** or **`accepted`**.

**Artisan accept:** **`pending`**; artisan must be **approved**, **accepting orders**, have the order’s **category**; if order already targets an artisan, only that artisan may accept. Accept sets **`accepted`** and assigns profile.

**Artisan reject:** **`pending`** and order **assigned** to this artisan → clears assignment, stays **pending**.

**Start:** **`accepted`** → **`in_progress`** (assigned artisan).

**Complete:** **`in_progress`** → **`completed`**; optional **`completion_notes`**; updates artisan completed count path in service layer.

**Disputed:** no dedicated mobile transition; mainly admin/Filament.

### Reviews

- Only the **customer** who owns the order.
- Order must be **`completed`**.
- **One review per order** (unique `order_id`).
- Order must have an **`artisan_profile_id`** (cannot review pool-only order without assigned artisan).

### Support tickets

- **`user_id`** on the ticket is always the mobile user who created it.
- **`related_order_id`** must reference an order that belongs to that user **as customer** or **as assigned artisan**.
- Message list for customers/artisans **never** returns **`is_internal`** staff notes.

### Notifications

- Stored in Laravel **`notifications`** table (database channel).
- **`read_at`** is set by mark-one or mark-all read endpoints.
- **`id`** for mark-read is the **UUID** primary key of the row.

---

## Flutter integration notes

### Storing the token

- Persist the plain token securely after register/login (e.g. **flutter_secure_storage**), not `SharedPreferences` alone, unless you accept the risk.
- Sanctum tokens are opaque strings; there is **no refresh token** in this stack — re-login issues a new token.

### Sending the header

```dart
headers: {
  'Accept': 'application/json',
  'Authorization': 'Bearer $token',
}
```

### Handling status codes

| Code | Suggested handling |
|------|---------------------|
| **401** | Clear local token; navigate to login; optionally try refresh policy (none here → login). |
| **403** | Show message; if staff account, explain wrong app; if role mismatch, switch build flavour or route. |
| **422** | Map `errors` to form fields / toast. |
| **429** | Backoff and retry; respect `Retry-After` if present. |

### Multipart uploads

- Use **`MultipartFile`** for each file; field names must match backend: **`images[]`** (orders), **`file`** (artisan uploads).
- Do not set `Content-Type: application/json` on multipart requests; let the client set the boundary.
- Large images: compress before upload to stay under **5 MB** (orders) / **5 MB** profile / **10 MB** documents.

---

## Postman

Import:

1. `postman/Domestic Services Mobile API.postman_collection.json`
2. `postman/Domestic Services Mobile API.postman_environment.json`

Select the **Domestic Services Mobile API** environment, set **`base_url`**, run **Register** or **Login** — tests save **`customer_token`**, **`artisan_token`**, and **`token`** where applicable. **Create Order** saves **`order_id`**; **Create Ticket** saves **`ticket_id`**; **List Notifications** saves **`notification_id`** for mark-read.

---

## Changelog source

This file was generated to match **`routes/api.php`** and the **`App\Http\Requests\Api\V1`** / **`App\Http\Resources\Api\V1`** tree. If routes change, update this doc and the Postman collection together.
