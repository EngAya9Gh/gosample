@php($baseUrl = url('/api/integration/v1'))
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>GoSample Integration API</title>
<meta name="description" content="API reference for external systems: create sample-transport tasks, track their status, and receive signed webhooks.">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500&family=IBM+Plex+Sans+Condensed:wght@500;600&family=IBM+Plex+Sans:wght@400;500;600&display=swap">
<style>
/* Layout: reference doc — sticky contents rail on the left, one reading column; code and tables scroll in their own boxes. */
:root {
  --bg: #F4F7F8;
  --surface: #FFFFFF;
  --ink: #102029;
  --muted: #566A75;
  --line: #D8E1E5;
  --accent: #0A7480;
  --accent-soft: #E1F0F1;
  --code-bg: #0F1E26;
  --code-fg: #D9E7EC;
  --code-dim: #7F98A3;
  --get-bg: #DDEFF0; --get-fg: #075E68;
  --post-bg: #FBECD3; --post-fg: #8A4B00;
  --final-bg: #E6E9F7; --final-fg: #34408C;
  --font-display: "IBM Plex Sans Condensed", "Arial Narrow", system-ui, sans-serif;
  --font-body: "IBM Plex Sans", system-ui, -apple-system, "Segoe UI", sans-serif;
  --font-mono: "IBM Plex Mono", ui-monospace, "SFMono-Regular", Menlo, Consolas, monospace;
}
@media (prefers-color-scheme: dark) {
  :root:not([data-theme="light"]) {
    --bg: #0A141A; --surface: #101D24; --ink: #E2ECF0; --muted: #8CA1AC; --line: #1F323C;
    --accent: #4CC3CB; --accent-soft: #12323A;
    --code-bg: #060E12; --code-fg: #D3E3EA; --code-dim: #6E8792;
    --get-bg: #10353A; --get-fg: #7FD6DC; --post-bg: #3A2A10; --post-fg: #F2C27A;
    --final-bg: #22284A; --final-fg: #AEB8F0;
    color-scheme: dark;
  }
}
:root[data-theme="dark"] {
  --bg: #0A141A; --surface: #101D24; --ink: #E2ECF0; --muted: #8CA1AC; --line: #1F323C;
  --accent: #4CC3CB; --accent-soft: #12323A;
  --code-bg: #060E12; --code-fg: #D3E3EA; --code-dim: #6E8792;
  --get-bg: #10353A; --get-fg: #7FD6DC; --post-bg: #3A2A10; --post-fg: #F2C27A;
  --final-bg: #22284A; --final-fg: #AEB8F0;
  color-scheme: dark;
}

* { box-sizing: border-box; }
html { padding-top: env(safe-area-inset-top, 0px); padding-bottom: env(safe-area-inset-bottom, 0px); }
body { margin: 0; }
img { max-width: 100%; }
[hidden] { display: none !important; }
body {
  background: var(--bg); color: var(--ink);
  font: 15px/1.65 var(--font-body);
  -webkit-font-smoothing: antialiased;
}
a { color: var(--accent); text-underline-offset: 3px; }
a:focus-visible, button:focus-visible { outline: 2px solid var(--accent); outline-offset: 2px; border-radius: 4px; }

.wrap {
  max-width: 1180px; margin: 0 auto;
  padding-left: max(16px, env(safe-area-inset-left, 0px));
  padding-right: max(16px, env(safe-area-inset-right, 0px));
  padding-block: 0 64px;
  display: grid; grid-template-columns: 220px minmax(0, 1fr); gap: 56px;
}

/* ---- masthead ---- */
.mast {
  border-bottom: 1px solid var(--line); background: var(--surface);
}
.mast-in {
  max-width: 1180px; margin: 0 auto;
  padding-left: max(16px, env(safe-area-inset-left, 0px));
  padding-right: max(16px, env(safe-area-inset-right, 0px));
  padding-block: 40px 32px;
  display: grid; gap: 14px;
}
.eyebrow { font: 500 12px/1 var(--font-mono); letter-spacing: .08em; text-transform: uppercase; color: var(--muted); }
h1 { font: 600 clamp(30px, 5vw, 44px)/1.08 var(--font-display); margin: 0; letter-spacing: -.01em; text-wrap: balance; }
.lede { max-width: 64ch; margin: 0; color: var(--muted); font-size: 16px; }
.envs { display: flex; flex-wrap: wrap; gap: 10px 28px; margin-top: 8px; }
.env { display: grid; gap: 4px; min-width: 0; }
.env b { font: 500 11px/1 var(--font-mono); letter-spacing: .08em; text-transform: uppercase; color: var(--muted); }
.env code { font: 13px/1.4 var(--font-mono); word-break: break-all; }

/* ---- contents rail ---- */
nav.toc { position: sticky; top: env(safe-area-inset-top, 0px); align-self: start; padding-top: 36px; max-height: 100vh; overflow-y: auto; }
.toc h2 { font: 500 11px/1 var(--font-mono); letter-spacing: .08em; text-transform: uppercase; color: var(--muted); margin: 0 0 12px; }
.toc ol { list-style: none; margin: 0 0 20px; padding: 0; display: grid; gap: 2px; }
.toc a { display: flex; align-items: center; gap: 8px; padding: 4px 8px; margin-left: -8px; border-radius: 6px; color: var(--ink); text-decoration: none; font-size: 14px; }
.toc a:hover { background: var(--accent-soft); }
.toc .m { font: 500 10px/1 var(--font-mono); width: 34px; text-align: center; padding: 3px 0; border-radius: 4px; flex: none; }
.toc code { font: 12.5px var(--font-mono); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }

/* ---- content ---- */
main { min-width: 0; padding-top: 28px; }
section { padding-top: 28px; scroll-margin-top: 12px; }
section + section { border-top: 1px solid var(--line); margin-top: 28px; }
h2 { font: 600 26px/1.2 var(--font-display); margin: 0 0 12px; text-wrap: balance; }
h3 { font: 600 19px/1.3 var(--font-display); margin: 32px 0 10px; display: flex; flex-wrap: wrap; align-items: center; gap: 10px; scroll-margin-top: 12px; }
h3 code { font: 500 16px var(--font-mono); }
p, ul, ol.steps { max-width: 68ch; }
ul { padding-left: 20px; }
li + li { margin-top: 4px; }
:not(pre) > code { font: 13px var(--font-mono); background: var(--accent-soft); padding: 1px 5px; border-radius: 4px; }

.m { font: 600 11px/1 var(--font-mono); letter-spacing: .04em; padding: 5px 8px; border-radius: 5px; }
.m.get { background: var(--get-bg); color: var(--get-fg); }
.m.post { background: var(--post-bg); color: var(--post-fg); }

/* code */
.code { position: relative; margin: 14px 0; }
pre {
  margin: 0; background: var(--code-bg); color: var(--code-fg);
  font: 13px/1.6 var(--font-mono); padding: 16px 18px; border-radius: 8px;
  overflow-x: auto; tab-size: 2;
}
pre .c { color: var(--code-dim); }
.copy {
  position: absolute; top: 8px; right: 8px;
  font: 500 11px var(--font-mono); letter-spacing: .04em;
  background: transparent; color: var(--code-dim); border: 1px solid #2A3E48; border-radius: 5px;
  padding: 4px 8px; cursor: pointer;
}
.copy:hover { color: var(--code-fg); border-color: var(--code-dim); }

/* tables */
.tbl { overflow-x: auto; margin: 14px 0; border: 1px solid var(--line); border-radius: 8px; background: var(--surface); }
table { border-collapse: collapse; width: 100%; font-size: 14px; }
th, td { text-align: left; vertical-align: top; padding: 9px 14px; border-bottom: 1px solid var(--line); }
tr:last-child td { border-bottom: 0; }
th { font: 500 11px/1.4 var(--font-mono); letter-spacing: .06em; text-transform: uppercase; color: var(--muted); background: var(--bg); }
td code { white-space: nowrap; }
td.num { font-variant-numeric: tabular-nums; font-family: var(--font-mono); font-size: 13px; }

/* status lifecycle */
.flow { background: var(--surface); border: 1px solid var(--line); border-radius: 10px; padding: 20px; margin: 16px 0; overflow-x: auto; }
.lane { display: flex; align-items: center; gap: 8px; flex-wrap: nowrap; min-width: max-content; }
.lane + .lane { margin-top: 12px; }
.st { font: 600 12px/1 var(--font-mono); padding: 8px 10px; border-radius: 6px; background: var(--get-bg); color: var(--get-fg); white-space: nowrap; }
.st.final { background: var(--final-bg); color: var(--final-fg); }
.st.cold { background: var(--accent-soft); color: var(--accent); border: 1px dashed var(--accent); }
.arr { color: var(--muted); font: 14px var(--font-mono); }
.lane small { color: var(--muted); font-size: 12.5px; margin-left: 6px; white-space: nowrap; }
.legend { display: flex; flex-wrap: wrap; gap: 6px 18px; margin-top: 14px; font-size: 12.5px; color: var(--muted); }
.legend span { display: inline-flex; align-items: center; gap: 6px; }
.legend i { width: 12px; height: 12px; border-radius: 3px; display: inline-block; }

.note { border-left: 3px solid var(--accent); background: var(--surface); padding: 12px 16px; border-radius: 0 8px 8px 0; max-width: 68ch; margin: 16px 0; }
.note p { margin: 0; }

/* code tabs */
.tabs { margin: 14px 0; }
.tablist { display: flex; gap: 4px; margin-bottom: 8px; }
.tablist button { font: 500 12px var(--font-mono); background: transparent; color: var(--muted); border: 1px solid var(--line); border-radius: 6px; padding: 5px 12px; cursor: pointer; }
.tablist button[aria-selected="true"] { background: var(--ink); color: var(--bg); border-color: var(--ink); }

footer { margin-top: 48px; padding-top: 20px; border-top: 1px solid var(--line); color: var(--muted); font-size: 13px; max-width: 68ch; }

@media (max-width: 900px) {
  .wrap { grid-template-columns: minmax(0, 1fr); gap: 0; }
  nav.toc { position: static; max-height: none; padding-top: 24px; border-bottom: 1px solid var(--line); padding-bottom: 8px; }
  .toc ol { grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); }
}
@media (prefers-reduced-motion: no-preference) { html { scroll-behavior: smooth; } }
</style>
</head>
<body>

<header class="mast">
  <div class="mast-in">
    <span class="eyebrow">API reference · v1</span>
    <h1>GoSample Integration API</h1>
    <p class="lede">Request medical-sample transport from GoSample, follow every task from pickup to delivery, and get status updates pushed to your system by webhook.</p>
    <div class="envs">
      <div class="env"><b>Base URL</b><code>{{ $baseUrl }}</code></div>
      <div class="env"><b>Environments</b><code>Staging and production each have their own base URL and API keys</code></div>
    </div>
  </div>
</header>

<div class="wrap">
  <nav class="toc" aria-label="Contents">
    <h2>Guide</h2>
    <ol>
      <li><a href="#auth">Authentication</a></li>
      <li><a href="#flow">Typical flow &amp; statuses</a></li>
      <li><a href="#errors">Responses &amp; errors</a></li>
      <li><a href="#task-object">The task object</a></li>
      <li><a href="#webhooks">Webhooks</a></li>
      <li><a href="#limits">Limits &amp; versioning</a></li>
    </ol>
    <h2>Endpoints</h2>
    <ol>
      <li><a href="#ep-lookups"><span class="m get">GET</span><code>/lookups</code></a></li>
      <li><a href="#ep-locations"><span class="m get">GET</span><code>/locations</code></a></li>
      <li><a href="#ep-create"><span class="m post">POST</span><code>/tasks</code></a></li>
      <li><a href="#ep-list"><span class="m get">GET</span><code>/tasks</code></a></li>
      <li><a href="#ep-show"><span class="m get">GET</span><code>/tasks/{id}</code></a></li>
      <li><a href="#ep-sample"><span class="m get">GET</span><code>/samples/{barcode}</code></a></li>
      <li><a href="#ep-webhook"><span class="m get">GET</span><code>/webhook</code></a></li>
      <li><a href="#ep-webhook-test"><span class="m post">POST</span><code>/webhook/test</code></a></li>
    </ol>
  </nav>

  <main>
    <section id="auth">
      <h2>Authentication</h2>
      <p>Send your API key in the <code>X-API-Key</code> header on every request. Requests and responses are JSON; send <code>Content-Type: application/json</code> on <code>POST</code>.</p>
      <div class="code"><pre>curl {{ $baseUrl }}/locations \
  -H "X-API-Key: gsk_your_key_here"</pre></div>
      <ul>
        <li>GoSample issues your key. Keep it on your servers; never put it in a mobile or browser app.</li>
        <li>A key belongs to one GoSample client account. Tasks you create are billed to that account, and you only see that account's tasks and locations.</li>
        <li>Staging and production use different keys.</li>
        <li>If a key leaks, ask GoSample to rotate it. The old key stops working immediately.</li>
      </ul>
      <p><strong>Times</strong> are ISO 8601. Send any offset (<code>2026-12-03T09:00:00+03:00</code> or <code>2026-12-03T06:00:00Z</code>); responses are always in Saudi time, <code>+03:00</code>.</p>
    </section>

    <section id="flow">
      <h2>Typical flow &amp; statuses</h2>
      <ol class="steps">
        <li><code>GET /locations</code> to find the pickup and drop-off location IDs.</li>
        <li><code>POST /tasks</code> with your own <code>external_reference</code>.</li>
        <li>Receive webhooks (<code>task.driver_assigned</code>, <code>task.status_changed</code>), or poll <code>GET /tasks?updated_since=…</code>.</li>
        <li><code>GET /tasks/{id}</code> for the final state and the list of scanned samples.</li>
      </ol>
      <p>A new task starts as <code>NEW</code> with no driver. GoSample operations assigns a driver, and you get <code>task.driver_assigned</code> when that happens.</p>

      <div class="flow" role="img" aria-label="Task status lifecycle: NEW to COLLECTED to CLOSED; optionally through IN_FREEZER and OUT_FREEZER; or NEW to NO_SAMPLES.">
        <div class="lane"><span class="st">NEW</span><span class="arr">→</span><span class="st">COLLECTED</span><span class="arr">→</span><span class="st final">CLOSED</span><small>direct delivery</small></div>
        <div class="lane"><span class="st">NEW</span><span class="arr">→</span><span class="st">COLLECTED</span><span class="arr">→</span><span class="st cold">IN_FREEZER</span><span class="arr">→</span><span class="st cold">OUT_FREEZER</span><span class="arr">→</span><span class="st final">CLOSED</span><small>via intermediate cold storage</small></div>
        <div class="lane"><span class="st">NEW</span><span class="arr">→</span><span class="st final">NO_SAMPLES</span><small>driver arrived, nothing to collect</small></div>
        <div class="legend">
          <span><i style="background:var(--get-bg)"></i>in progress</span>
          <span><i style="background:var(--accent-soft);border:1px dashed var(--accent)"></i>cold-chain storage</span>
          <span><i style="background:var(--final-bg)"></i>final</span>
        </div>
      </div>

      <div class="tbl"><table>
        <thead><tr><th>Status</th><th>Meaning</th></tr></thead>
        <tbody>
          <tr><td><code>NEW</code></td><td>Task created, waiting for the driver to collect the samples.</td></tr>
          <tr><td><code>COLLECTED</code></td><td>Samples collected from the pickup location.</td></tr>
          <tr><td><code>IN_FREEZER</code></td><td>Samples placed in intermediate cold storage.</td></tr>
          <tr><td><code>OUT_FREEZER</code></td><td>Samples taken out of cold storage, on the way to the destination.</td></tr>
          <tr><td><code>CLOSED</code></td><td>Samples delivered to the destination. Final.</td></tr>
          <tr><td><code>NO_SAMPLES</code></td><td>The driver reached the pickup location and there were no samples. Final.</td></tr>
        </tbody>
      </table></div>
      <div class="note"><p>A task that is still <code>NEW</code>, with no samples scanned, after its pickup day has passed is removed as unused. <code>GET /tasks/{id}</code> then returns <code>404</code>. If you still need the transport, create a new task.</p></div>
    </section>

    <section id="errors">
      <h2>Responses &amp; errors</h2>
      <p>Every response uses the same envelope.</p>
      <div class="code"><pre><span class="c">// success</span>
{ "success": true, "data": { … }, "meta": { … } }

<span class="c">// error</span>
{
  "success": false,
  "error": {
    "code": "validation_failed",
    "message": "The given data was invalid.",
    "details": { "pickup_time": ["The pickup time field is required."] }
  }
}</pre></div>
      <div class="tbl"><table>
        <thead><tr><th>HTTP</th><th>error.code</th><th>When</th><th>What to do</th></tr></thead>
        <tbody>
          <tr><td class="num">401</td><td><code>unauthenticated</code></td><td>Missing, wrong or revoked API key</td><td>Check the <code>X-API-Key</code> header</td></tr>
          <tr><td class="num">403</td><td><code>forbidden</code></td><td>The GoSample client account is disabled</td><td>Contact GoSample</td></tr>
          <tr><td class="num">404</td><td><code>not_found</code></td><td>Unknown endpoint, or the resource is not on your account</td><td>Don't retry</td></tr>
          <tr><td class="num">405</td><td><code>method_not_allowed</code></td><td>Wrong HTTP method</td><td>Fix the request</td></tr>
          <tr><td class="num">409</td><td><code>webhook_not_configured</code></td><td><code>POST /webhook/test</code> with no webhook URL set</td><td>Send GoSample your URL</td></tr>
          <tr><td class="num">422</td><td><code>validation_failed</code></td><td>Invalid input; <code>details</code> lists problems by field</td><td>Fix the request; don't retry as-is</td></tr>
          <tr><td class="num">429</td><td><code>rate_limited</code></td><td>Too many requests</td><td>Wait <code>Retry-After</code> seconds</td></tr>
          <tr><td class="num">500</td><td><code>server_error</code></td><td>Unexpected error on our side</td><td>Retry with backoff. <code>POST /tasks</code> is safe to retry with the same <code>external_reference</code></td></tr>
        </tbody>
      </table></div>
    </section>

    <section id="endpoints">
      <h2>Endpoints</h2>
      <p>Paths are relative to the base URL above.</p>

      <h3 id="ep-lookups"><span class="m get">GET</span><code>/lookups</code></h3>
      <p>Every code the API accepts or returns: task types, statuses, sample receiving statuses and webhook events, each with a description.</p>
      <div class="code"><pre>{
  "success": true,
  "data": {
    "task_types": [
      { "code": "SAMPLE", "description": "Individual samples, each scanned by barcode." },
      { "code": "BOX",    "description": "Sealed boxes / bags counted as units." }
    ],
    "task_statuses": [ { "code": "NEW", "description": "…" }, … ],
    "sample_receiving_statuses": ["RECEIVED", "PENDING", "LOST"],
    "webhook_events": [ { "code": "task.created", "description": "…" }, … ]
  }
}</pre></div>

      <h3 id="ep-locations"><span class="m get">GET</span><code>/locations</code></h3>
      <p>Active pickup and drop-off locations linked to your account. Use their <code>id</code> when creating tasks. To add a location, ask GoSample.</p>
      <div class="code"><pre>{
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
}</pre></div>

      <h3 id="ep-create"><span class="m post">POST</span><code>/tasks</code></h3>
      <p>Creates one transport task from <code>from_location_id</code> to <code>to_location_id</code>.</p>
      <div class="tbl"><table>
        <thead><tr><th>Field</th><th>Type</th><th>Required</th><th>Notes</th></tr></thead>
        <tbody>
          <tr><td><code>external_reference</code></td><td>string ≤ 191</td><td>Recommended</td><td>Your own ID (order or shipment number). Makes the call idempotent: sending it again returns the existing task instead of creating a duplicate.</td></tr>
          <tr><td><code>from_location_id</code></td><td>integer</td><td>Yes</td><td>Pickup location, from <code>GET /locations</code></td></tr>
          <tr><td><code>to_location_id</code></td><td>integer</td><td>Yes</td><td>Drop-off location; must differ from the pickup</td></tr>
          <tr><td><code>task_type</code></td><td><code>SAMPLE</code> | <code>BOX</code></td><td>Yes</td><td>See <code>/lookups</code></td></tr>
          <tr><td><code>pickup_time</code></td><td>ISO 8601</td><td>Yes</td><td>Requested pickup time</td></tr>
          <tr><td><code>dropoff_time</code></td><td>ISO 8601</td><td>Yes</td><td>Requested delivery time, at or after <code>pickup_time</code></td></tr>
          <tr><td><code>notes</code></td><td>string ≤ 1000</td><td>No</td><td>Free text for the operations team and driver</td></tr>
        </tbody>
      </table></div>
      <div class="code"><pre>curl -X POST {{ $baseUrl }}/tasks \
  -H "X-API-Key: gsk_your_key_here" \
  -H "Content-Type: application/json" \
  -d '{
    "external_reference": "ORD-2026-000123",
    "from_location_id": 10,
    "to_location_id": 11,
    "task_type": "SAMPLE",
    "pickup_time": "2026-12-03T09:00:00+03:00",
    "dropoff_time": "2026-12-03T11:00:00+03:00",
    "notes": "Cold chain: 2-8 °C"
  }'</pre></div>
      <ul>
        <li><strong>201 Created</strong>: a new task was created, <code>meta.created: true</code>.</li>
        <li><strong>200 OK</strong>: a task with this <code>external_reference</code> already existed and is returned unchanged, <code>meta.created: false</code>. The new body is ignored.</li>
        <li><strong>422</strong> with <code>details.from_location_id</code> or <code>details.to_location_id</code> when a location is unknown or not on your account.</li>
      </ul>
      <div class="code"><pre>{
  "success": true,
  "data": { "id": 845210, "external_reference": "ORD-2026-000123", "status": "NEW", … },
  "meta": { "created": true }
}</pre></div>

      <h3 id="ep-list"><span class="m get">GET</span><code>/tasks</code></h3>
      <p>Your tasks, newest first, paginated. Includes tasks GoSample operations created for your account; those have <code>external_reference: null</code>.</p>
      <div class="tbl"><table>
        <thead><tr><th>Query</th><th>Notes</th></tr></thead>
        <tbody>
          <tr><td><code>status</code></td><td>One status, e.g. <code>COLLECTED</code></td></tr>
          <tr><td><code>external_reference</code></td><td>The task you created with this reference</td></tr>
          <tr><td><code>pickup_from</code>, <code>pickup_to</code></td><td>Range on <code>pickup_time</code> (ISO 8601)</td></tr>
          <tr><td><code>updated_since</code></td><td>Tasks changed at or after this time. Use it for incremental polling</td></tr>
          <tr><td><code>per_page</code></td><td>1–100, default 25</td></tr>
          <tr><td><code>page</code></td><td>Default 1</td></tr>
        </tbody>
      </table></div>
      <div class="code"><pre>{
  "success": true,
  "data": [ { "id": 845210, … } ],
  "meta": { "current_page": 1, "per_page": 25, "total": 1, "last_page": 1 }
}</pre></div>

      <h3 id="ep-show"><span class="m get">GET</span><code>/tasks/{id}</code></h3>
      <p>The <a href="#task-object">task object</a> plus the samples the driver scanned.</p>
      <div class="code"><pre>"samples": [
  {
    "barcode": "LAB-99812",
    "sample_type": "Blood",
    "temperature_type": "Refrigerate",
    "bag_code": "BAG-17",
    "receiving_status": "RECEIVED",
    "scanned_at": "2026-12-03T09:14:02+03:00"
  }
]</pre></div>
      <p><code>receiving_status</code> is <code>PENDING</code> (scanned by the driver, not yet confirmed at the destination), <code>RECEIVED</code> (confirmed received) or <code>LOST</code>.</p>

      <h3 id="ep-sample"><span class="m get">GET</span><code>/samples/{barcode}</code></h3>
      <p>The most recent scan of a barcode on one of your tasks, with that task.</p>
      <div class="code"><pre>{
  "success": true,
  "data": {
    "barcode": "LAB-99812",
    "sample_type": "Blood",
    "temperature_type": "Refrigerate",
    "bag_code": "BAG-17",
    "receiving_status": "PENDING",
    "scanned_at": "2026-12-03T09:14:02+03:00",
    "task": { "id": 845210, "status": "COLLECTED", … }
  }
}</pre></div>

      <h3 id="ep-webhook"><span class="m get">GET</span><code>/webhook</code></h3>
      <p>Your webhook settings: <code>{ "url": "…", "enabled": true, "events": [ … ] }</code>. GoSample sets the URL for you.</p>

      <h3 id="ep-webhook-test"><span class="m post">POST</span><code>/webhook/test</code></h3>
      <p>Sends a signed <code>ping</code> event to your URL right away and reports how your server answered.</p>
      <div class="code"><pre>{ "success": true, "data": { "delivery_id": "1c0b…", "delivered": true, "response_code": 200, "error": null } }</pre></div>
    </section>

    <section id="task-object">
      <h2>The task object</h2>
      <p>The same shape appears in API responses and in webhook payloads.</p>
      <div class="code"><pre>{
  "id": 845210,
  "external_reference": "ORD-2026-000123",
  "status": "COLLECTED",
  "task_type": "SAMPLE",
  "from_location": { "id": 10, "name": "Hospital X", "arabic_name": "مستشفى X" },
  "to_location":   { "id": 11, "name": "Central Lab", "arabic_name": "المختبر المركزي" },
  "pickup_time":  "2026-12-03T09:00:00+03:00",
  "dropoff_time": "2026-12-03T11:00:00+03:00",
  "notes": "Cold chain: 2-8 °C",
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
}</pre></div>
      <ul>
        <li><code>driver</code> is <code>null</code> until a driver is assigned.</li>
        <li>Each <code>timeline</code> entry stays <code>null</code> until that step happens.</li>
        <li><code>external_reference</code> is only shown to the integration that set it.</li>
      </ul>
    </section>

    <section id="webhooks">
      <h2>Webhooks</h2>
      <p>Send GoSample an <code>https://</code> URL. You get back a webhook secret (<code>whsec_…</code>) for checking signatures. GoSample then sends an HTTP <code>POST</code> for each event on any task of your account.</p>
      <div class="tbl"><table>
        <thead><tr><th>Event</th><th>Sent when</th><th>Extra in data</th></tr></thead>
        <tbody>
          <tr><td><code>task.created</code></td><td>A task is created for your account, through the API or by GoSample operations</td><td>—</td></tr>
          <tr><td><code>task.driver_assigned</code></td><td>A driver is assigned or re-assigned</td><td>—</td></tr>
          <tr><td><code>task.status_changed</code></td><td>The task moves to a new status</td><td><code>previous_status</code></td></tr>
          <tr><td><code>ping</code></td><td>You call <code>POST /webhook/test</code></td><td><code>message</code></td></tr>
        </tbody>
      </table></div>
      <div class="code"><pre>POST /webhooks/gosample HTTP/1.1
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
    "task": { … the task object … },
    "previous_status": "NEW"
  }
}</pre></div>

      <h3 id="verify">Verifying the signature</h3>
      <p><code>X-GoSample-Signature</code> is <code>sha256=</code> followed by the hex HMAC-SHA256 of <code>"{X-GoSample-Timestamp}.{raw body}"</code>, keyed with your webhook secret. Hash the raw body bytes before parsing the JSON, compare in constant time, and reject timestamps older than 5 minutes.</p>
      <div class="tabs" data-tabs>
        <div class="tablist" role="tablist">
          <button type="button" role="tab" id="tab-node" aria-selected="true" aria-controls="pane-node">Node.js</button>
          <button type="button" role="tab" id="tab-php" aria-selected="false" aria-controls="pane-php">PHP</button>
          <button type="button" role="tab" id="tab-py" aria-selected="false" aria-controls="pane-py">Python</button>
        </div>
        <div class="code" role="tabpanel" id="pane-node" aria-labelledby="tab-node"><pre>const crypto = require('crypto');

function isValid(rawBody, headers, secret) {
  const ts = headers['x-gosample-timestamp'];
  if (Math.abs(Date.now() / 1000 - Number(ts)) > 300) return false;
  const expected = 'sha256=' + crypto
    .createHmac('sha256', secret)
    .update(`${ts}.${rawBody}`)
    .digest('hex');
  const given = headers['x-gosample-signature'] || '';
  return given.length === expected.length &&
         crypto.timingSafeEqual(Buffer.from(given), Buffer.from(expected));
}</pre></div>
        <div class="code" role="tabpanel" id="pane-php" aria-labelledby="tab-php" hidden><pre>$ts       = $_SERVER['HTTP_X_GOSAMPLE_TIMESTAMP'] ?? '';
$body     = file_get_contents('php://input');
$expected = 'sha256=' . hash_hmac('sha256', $ts . '.' . $body, $secret);
$valid    = abs(time() - (int) $ts) &lt;= 300
         &amp;&amp; hash_equals($expected, $_SERVER['HTTP_X_GOSAMPLE_SIGNATURE'] ?? '');</pre></div>
        <div class="code" role="tabpanel" id="pane-py" aria-labelledby="tab-py" hidden><pre>import hmac, hashlib, time

def is_valid(raw_body: bytes, headers, secret: str) -&gt; bool:
    ts = headers.get("X-GoSample-Timestamp", "")
    if abs(time.time() - int(ts or 0)) &gt; 300:
        return False
    expected = "sha256=" + hmac.new(
        secret.encode(), f"{ts}.".encode() + raw_body, hashlib.sha256
    ).hexdigest()
    return hmac.compare_digest(expected, headers.get("X-GoSample-Signature", ""))</pre></div>
      </div>

      <h3 id="retries">Responding, retries and ordering</h3>
      <ul>
        <li>Reply with any <strong>2xx within 10 seconds</strong>. Do slow work after replying.</li>
        <li>Anything else, or a timeout, is a failure. GoSample retries after 1 min, 5 min, 15 min, 1 h, 3 h and 12 h (7 attempts in total), then drops the delivery. Catch up with <code>GET /tasks?updated_since=…</code>.</li>
        <li>Redirects are not followed. Give GoSample the final URL.</li>
        <li>Deduplicate on <code>X-GoSample-Delivery</code>. A retry can arrive after you already processed the event.</li>
        <li>Order is not guaranteed, because a retry can land after a newer event. Keep the version with the latest <code>data.task.updated_at</code>, and treat <code>CLOSED</code> and <code>NO_SAMPLES</code> as final.</li>
      </ul>
    </section>

    <section id="limits">
      <h2>Limits &amp; versioning</h2>
      <ul>
        <li><strong>Rate limit:</strong> 120 requests per minute per API key. Over the limit you get <code>429</code> with a <code>Retry-After</code> header.</li>
        <li><strong>Page size:</strong> up to 100 tasks per page.</li>
        <li><strong>Versioning:</strong> new fields may be added to v1 responses at any time, so ignore fields you don't recognise. Removing or renaming a field only happens in a new version (<code>/v2</code>).</li>
      </ul>
      <footer>GoSample Integration API v1. For a key, a webhook URL or a new location, contact your GoSample account manager.</footer>
    </section>
  </main>
</div>

<script>
(function () {
  // copy buttons on code blocks
  document.querySelectorAll('.code').forEach(function (box) {
    var pre = box.querySelector('pre');
    if (!pre) return;
    var btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'copy';
    btn.textContent = 'Copy';
    btn.addEventListener('click', function () {
      var text = pre.innerText;
      var done = function () { btn.textContent = 'Copied'; setTimeout(function () { btn.textContent = 'Copy'; }, 1500); };
      var fallback = function () {
        var r = document.createRange(); r.selectNodeContents(pre);
        var s = window.getSelection(); s.removeAllRanges(); s.addRange(r);
        btn.textContent = 'Selected — press Ctrl/⌘+C';
        setTimeout(function () { btn.textContent = 'Copy'; }, 2500);
      };
      try {
        navigator.clipboard.writeText(text).then(done, fallback);
      } catch (e) { fallback(); }
    });
    box.appendChild(btn);
  });

  // language tabs
  document.querySelectorAll('[data-tabs]').forEach(function (group) {
    var tabs = group.querySelectorAll('[role="tab"]');
    tabs.forEach(function (tab) {
      tab.addEventListener('click', function () {
        tabs.forEach(function (t) {
          var on = t === tab;
          t.setAttribute('aria-selected', on ? 'true' : 'false');
          document.getElementById(t.getAttribute('aria-controls')).hidden = !on;
        });
      });
    });
  });
})();
</script>
</body>
</html>
