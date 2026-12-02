# GoSample Integration API — v1

This API lets your system request sample-transport tasks from GoSample, follow them until delivery, and receive real-time status updates by webhook.

- **Base URL:** `https://<gosample-host>/api/integration/v1` (sent to you with your API key)
- **Format:** JSON in, JSON out. Send `Content-Type: application/json` on `POST`.
- **Times:** ISO 8601. You may send any offset (`2026-12-03T09:00:00+03:00` or `2026-12-03T06:00:00Z`); responses are always in Saudi time (`+03:00`).

## Contents

1. [Authentication](#1-authentication)
2. [Typical flow](#2-typical-flow)
3. [Responses and errors](#3-responses-and-errors)
4. [Endpoints](#4-endpoints)
5. [The task object](#5-the-task-object)
6. [Webhooks](#6-webhooks)
7. [Limits](#7-limits)

---

## 1. Authentication

Every request carries your API key in the `X-API-Key` header:

```http
GET /api/integration/v1/locations
X-API-Key: gsk_xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx
```

- GoSample issues the key. Keep it server-side only; never ship it in a mobile or browser app.
- One key belongs to one GoSample client account. Every task you create is billed to that account, and you can only see that account's tasks and locations.
- If a key leaks, ask GoSample to rotate it. The old key stops working right away.

## 2. Typical flow

```text
1. GET  /locations                → pick from_location_id / to_location_id
2. POST /tasks                    → create the task, with your own external_reference
3. Webhooks (recommended)         → task.driver_assigned, task.status_changed …
   or poll GET /tasks?updated_since=…
4. GET  /tasks/{id}               → final state and scanned samples
```

New tasks start as `NEW` with no driver. GoSample operations assigns a driver, and you get a `task.driver_assigned` webhook when that happens.

### Task status lifecycle

```text
NEW ──► COLLECTED ──► CLOSED
 │          │            ▲
 │          └─► IN_FREEZER ─► OUT_FREEZER ─┘   (only when samples go through intermediate cold storage)
 │
 └──► NO_SAMPLES                               (driver arrived, nothing to collect)
```

`CLOSED` and `NO_SAMPLES` are final.

A task that is still `NEW`, with no samples scanned, once its pickup day has passed is treated as unused and removed. After that, `GET /tasks/{id}` returns `404`. If you still need the transport, create a new task.

| Status | Meaning |
|---|---|
| `NEW` | Task created, waiting for the driver to collect the samples. |
| `COLLECTED` | Samples collected from the pickup location. |
| `IN_FREEZER` | Samples placed in intermediate cold storage. |
| `OUT_FREEZER` | Samples taken out of cold storage, on the way to the destination. |
| `CLOSED` | Samples delivered to the destination. |
| `NO_SAMPLES` | The driver reached the pickup location and there were no samples. |

## 3. Responses and errors

Success:

```json
{ "success": true, "data": { ... }, "meta": { ... } }
```

Error:

```json
{
  "success": false,
  "error": {
    "code": "validation_failed",
    "message": "The given data was invalid.",
    "details": { "pickup_time": ["The pickup time field is required."] }
  }
}
```

| HTTP | `error.code` | When | What to do |
|---|---|---|---|
| 401 | `unauthenticated` | Missing, wrong or revoked API key | Check the `X-API-Key` header |
| 403 | `forbidden` | The GoSample client account is disabled | Contact GoSample |
| 404 | `not_found` | Unknown endpoint, or the resource is not on your account | Don't retry |
| 405 | `method_not_allowed` | Wrong HTTP method | Fix the request |
| 409 | `webhook_not_configured` | `POST /webhook/test` without a webhook URL | Ask GoSample to set your URL |
| 422 | `validation_failed` | Invalid input. `details` lists the problems by field | Fix the request, don't retry as-is |
| 429 | `rate_limited` | Too many requests | Wait for `Retry-After` seconds |
| 500 | `server_error` | Unexpected error on our side | Retry with backoff. `POST /tasks` is safe to retry with the same `external_reference` |

## 4. Endpoints

| Method | Path | Purpose |
|---|---|---|
| GET | `/lookups` | All codes the API uses (task types, statuses, webhook events) |
| GET | `/locations` | Pickup / drop-off locations available to your account |
| POST | `/tasks` | Create a task |
| GET | `/tasks` | List and search your tasks |
| GET | `/tasks/{id}` | One task, including its scanned samples |
| GET | `/samples/{barcode}` | Find a sample by barcode |
| GET | `/webhook` | Your webhook configuration |
| POST | `/webhook/test` | Send a signed test event to your webhook now |

### GET /lookups

```json
{
  "success": true,
  "data": {
    "task_types": [
      { "code": "SAMPLE", "description": "Individual samples, each scanned by barcode." },
      { "code": "BOX", "description": "Sealed boxes / bags counted as units." }
    ],
    "task_statuses": [ { "code": "NEW", "description": "..." }, "..." ],
    "sample_receiving_statuses": ["RECEIVED", "PENDING", "LOST"],
    "webhook_events": [ { "code": "task.created", "description": "..." }, "..." ]
  }
}
```

### GET /locations

Returns only active locations linked to your account. Use their `id` when you create tasks. To add a location, ask GoSample.

```json
{
  "success": true,
  "data": [
    {
      "id": 11,
      "name": "Central Lab",
      "arabic_name": "المختبر المركزي",
      "city": "Riyadh",
      "neighborhood": "Al Olaya",
      "lat": 24.7136,
      "lng": 46.6753
    }
  ]
}
```

### POST /tasks

Creates one transport task from `from_location_id` to `to_location_id`.

| Field | Type | Required | Notes |
|---|---|---|---|
| `external_reference` | string ≤ 191 | Recommended | Your own ID for this request (order no., shipment no.). Makes the call **idempotent**: sending it again returns the existing task instead of creating a duplicate. |
| `from_location_id` | integer | Yes | Pickup location, from `GET /locations` |
| `to_location_id` | integer | Yes | Drop-off location, must differ from `from_location_id` |
| `task_type` | `SAMPLE` \| `BOX` | Yes | See `/lookups` |
| `pickup_time` | ISO 8601 | Yes | Requested pickup time |
| `dropoff_time` | ISO 8601 | Yes | Requested delivery time, at or after `pickup_time` |
| `notes` | string ≤ 1000 | No | Free text for the operations team / driver |

```http
POST /api/integration/v1/tasks
X-API-Key: gsk_...
Content-Type: application/json

{
  "external_reference": "ORD-2026-000123",
  "from_location_id": 10,
  "to_location_id": 11,
  "task_type": "SAMPLE",
  "pickup_time": "2026-12-03T09:00:00+03:00",
  "dropoff_time": "2026-12-03T11:00:00+03:00",
  "notes": "Cold chain: 2-8°C"
}
```

**201 Created**: a new task was created (`meta.created: true`).
**200 OK**: a task with this `external_reference` already existed. It is returned unchanged (`meta.created: false`) and the new body is ignored.

```json
{
  "success": true,
  "data": { "id": 845210, "external_reference": "ORD-2026-000123", "status": "NEW", "...": "see §5" },
  "meta": { "created": true }
}
```

If a location is unknown or not on your account, you get `422` with `details.from_location_id` or `details.to_location_id`.

### GET /tasks

Newest first, paginated.

| Query param | Notes |
|---|---|
| `status` | One status, e.g. `COLLECTED` |
| `external_reference` | Find the task you created with this reference |
| `pickup_from`, `pickup_to` | Range on `pickup_time` (ISO 8601) |
| `updated_since` | Tasks changed at or after this time. Use it for incremental polling |
| `per_page` | 1–100, default 25 |
| `page` | Page number, default 1 |

```json
{
  "success": true,
  "data": [ { "id": 845210, "...": "task object" } ],
  "meta": { "current_page": 1, "per_page": 25, "total": 1, "last_page": 1 }
}
```

The list returns every task on your account, including tasks GoSample operations created for you. Those have `external_reference: null`.

### GET /tasks/{id}

Same as the task object in §5, plus a `samples` array:

```json
"samples": [
  {
    "barcode": "LAB-99812",
    "sample_type": "Blood",
    "temperature_type": "Refrigerate",
    "bag_code": "BAG-17",
    "receiving_status": "RECEIVED",
    "scanned_at": "2026-12-03T09:14:02+03:00"
  }
]
```

`receiving_status` is one of:
- `PENDING`: scanned by the driver, not yet confirmed at the destination.
- `RECEIVED`: confirmed received.
- `LOST`: marked lost.

### GET /samples/{barcode}

Returns the most recent scan of a barcode on one of your tasks, with that task:

```json
{
  "success": true,
  "data": {
    "barcode": "LAB-99812",
    "sample_type": "Blood",
    "temperature_type": "Refrigerate",
    "bag_code": "BAG-17",
    "receiving_status": "PENDING",
    "scanned_at": "2026-12-03T09:14:02+03:00",
    "task": { "id": 845210, "status": "COLLECTED", "...": "task object" }
  }
}
```

### GET /webhook and POST /webhook/test

`GET /webhook` returns `{ "url": "...", "enabled": true, "events": [...] }`.

`POST /webhook/test` sends a signed `ping` event to your URL right away and reports what happened:

```json
{ "success": true, "data": { "delivery_id": "1c0b…", "delivered": true, "response_code": 200, "error": null } }
```

## 5. The task object

Used in API responses and in webhook payloads.

```json
{
  "id": 845210,
  "external_reference": "ORD-2026-000123",
  "status": "COLLECTED",
  "task_type": "SAMPLE",
  "from_location": { "id": 10, "name": "Hospital X", "arabic_name": "مستشفى X" },
  "to_location":   { "id": 11, "name": "Central Lab", "arabic_name": "المختبر المركزي" },
  "pickup_time":  "2026-12-03T09:00:00+03:00",
  "dropoff_time": "2026-12-03T11:00:00+03:00",
  "notes": "Cold chain: 2-8°C",
  "driver": { "name": "Ahmed" },
  "samples_count": 12,
  "timeline": {
    "created_at":     "2026-12-02T15:20:11+03:00",
    "collected_at":   "2026-12-03T09:16:40+03:00",
    "in_freezer_at":  null,
    "out_freezer_at": null,
    "delivered_at":   null,
    "no_samples_at":  null
  },
  "updated_at": "2026-12-03T09:16:40+03:00"
}
```

- `driver` is `null` until a driver is assigned.
- A `timeline` entry stays `null` until that step happens.
- `external_reference` is only shown to the integration that set it.

## 6. Webhooks

Webhooks let you skip polling. Send GoSample an `https://` URL. You'll get back a **webhook secret** (`whsec_…`) to verify signatures. GoSample sends an HTTP `POST` for each event on any task of your account.

### Events

| Event | Sent when | Extra fields in `data` |
|---|---|---|
| `task.created` | A task is created for your account, by you through the API or by GoSample operations | — |
| `task.driver_assigned` | A driver is assigned or re-assigned | — |
| `task.status_changed` | The task's status changes | `previous_status` |
| `ping` | You call `POST /webhook/test` | `message` |

### Request

```http
POST https://your-system.example/webhooks/gosample
Content-Type: application/json
User-Agent: GoSample-Webhooks/1.0
X-GoSample-Event: task.status_changed
X-GoSample-Delivery: 7f1d6a8e-3c1b-4f8e-9a51-0f3c2f8b9d10
X-GoSample-Timestamp: 1764745000
X-GoSample-Signature: sha256=5d1c0f…

{
  "id": "7f1d6a8e-3c1b-4f8e-9a51-0f3c2f8b9d10",
  "event": "task.status_changed",
  "occurred_at": "2026-12-03T09:16:41+03:00",
  "data": {
    "task": { "...": "task object, §5" },
    "previous_status": "NEW"
  }
}
```

### Verifying the signature

`X-GoSample-Signature` is `sha256=` followed by the hex HMAC-SHA256 of `"{X-GoSample-Timestamp}.{raw request body}"`, keyed with your webhook secret.

1. Compute the HMAC over the **raw** body bytes, before any JSON parsing.
2. Compare it in constant time.
3. Reject the request if the timestamp is more than 5 minutes old (stops replays).

Node.js:

```js
const crypto = require('crypto');

function isValid(rawBody, headers, secret) {
  const ts = headers['x-gosample-timestamp'];
  if (Math.abs(Date.now() / 1000 - Number(ts)) > 300) return false;
  const expected = 'sha256=' + crypto.createHmac('sha256', secret).update(`${ts}.${rawBody}`).digest('hex');
  const given = headers['x-gosample-signature'] || '';
  return given.length === expected.length &&
         crypto.timingSafeEqual(Buffer.from(given), Buffer.from(expected));
}
```

PHP:

```php
$ts       = $_SERVER['HTTP_X_GOSAMPLE_TIMESTAMP'] ?? '';
$body     = file_get_contents('php://input');
$expected = 'sha256=' . hash_hmac('sha256', $ts . '.' . $body, $secret);
$valid    = abs(time() - (int) $ts) <= 300
         && hash_equals($expected, $_SERVER['HTTP_X_GOSAMPLE_SIGNATURE'] ?? '');
```

Python:

```python
import hmac, hashlib, time

def is_valid(raw_body: bytes, headers, secret: str) -> bool:
    ts = headers.get("X-GoSample-Timestamp", "")
    if abs(time.time() - int(ts or 0)) > 300:
        return False
    expected = "sha256=" + hmac.new(secret.encode(), f"{ts}.".encode() + raw_body, hashlib.sha256).hexdigest()
    return hmac.compare_digest(expected, headers.get("X-GoSample-Signature", ""))
```

### Responding, retries, ordering

- Reply with any **2xx within 10 seconds**. Do slow work after you reply.
- Any other reply, or a timeout, counts as a failure. GoSample then retries after **1 min, 5 min, 15 min, 1 h, 3 h and 12 h**, up to 7 attempts in total. After that the delivery is dropped. You can catch up with `GET /tasks?updated_since=…`.
- Redirects are not followed. Give GoSample the final URL.
- **Deduplicate on `X-GoSample-Delivery`.** A retry can reach you after you already processed the event.
- **Order is not guaranteed**, because a retried event can arrive after a newer one. Keep the task with the latest `data.task.updated_at`, and treat `CLOSED` and `NO_SAMPLES` as final.

## 7. Limits

- **Rate limit:** 120 requests per minute per API key. Over the limit you get `429` with a `Retry-After` header.
- **Page size:** at most 100 tasks per page.

---

*v1. New fields may be added to responses without notice, so ignore fields you don't recognise. Removing or renaming fields would only happen in a new version (`/v2`).*
