# WP Service Quote Manager Technical Design

Feature Name: service-quote-manager
Updated: 2026-07-22

## Description

The plugin is a bounded WordPress/PHP portfolio project. A thin bootstrap wires independent form, domain, persistence, admin, settings, CSV, webhook, and lifecycle modules. Domain services own validation and transitions so every entry point applies one rule set.

## Architecture

```mermaid
flowchart TD
    Entry[WordPress hooks] --> Container[Plugin container]
    Container --> Form[Public form controller]
    Container --> Admin[Admin controllers]
    Form --> Domain[Request service]
    Admin --> Domain
    Domain --> Requests[Request repository]
    Domain --> Events[Domain events]
    Events --> Delivery[Webhook scheduler]
    Delivery --> Jobs[Delivery job repository]
    Jobs --> Worker[Cron worker]
```

## Components and interfaces

- `Plugin`: registers hooks and constructs dependencies.
- `RequestValidator`: converts raw fields into a validated request command or field errors.
- `RequestService`: creates requests, applies transitions, and emits domain events.
- `RequestRepository`: encapsulates the private custom post type, metadata, queries, and history.
- `QuoteFormController`: renders shortcode markup and handles POST submissions.
- `AdminController`: owns list, detail, notes, transition, settings, and CSV actions.
- `WebhookSigner`: serializes canonical JSON and signs `<timestamp>.<body>`.
- `DeliveryRepository`: stores pending, processing, delivered, and failed jobs.
- `DeliveryWorker`: claims due jobs, sends requests through the WordPress HTTP API, and schedules bounded retries.
- `LifecycleService`: owns capability, schema, schedule, deactivation, and optional uninstall cleanup.

## Data models

`sqm_request` is the non-public custom post type defined in `INTERFACES.md`. Registered metadata stores normalized visitor fields, current status, consumed submission token, and webhook state. Private `sqm_status_history` and `sqm_internal_note` comments provide append-only history through plugin interfaces.

`{$wpdb->prefix}sqm_submission_tokens` provides an atomic one-time form token through a unique token hash and conditional claim. `{$wpdb->prefix}sqm_webhook_jobs` stores delivery UUID, request ID, event, payload JSON, attempt count, state, next attempt, lease expiry, HTTP status, redacted error code, created time, and updated time. `(request_id, event)` and delivery UUID are unique. `(state, next_attempt)` is indexed for worker queries.

## Correctness properties

- One consumed submission token creates at most one Request.
- One webhook-enabled Request creates at most one Delivery Job for `(request_id, quote_request.created)`.
- Status changes follow only the transition graph in `INTERFACES.md`.
- A delivered job has one successful attempt and no future schedule.
- Each signature is reproducible from the exact emitted body, timestamp, and configured secret.
- Retry count never exceeds four total attempts.
- CSV column order remains stable for version 1.

## Error handling

- Validation failures return field-level errors and preserve safe values.
- Persistence failures return a generic visitor response and a redacted administrator diagnostic.
- Cron claims due jobs by conditionally changing `pending` or expired `processing` to `processing` with a five-minute lease.
- HTTP 408, 429, 5xx, and transport errors are retryable; other 4xx responses are terminal.
- Missing webhook configuration sets Request webhook state to `disabled` and creates no job.
- A job insert failure sets Request webhook state to `pending`; each worker run recovers pending Requests through the unique `(request_id, event)` key.
- Settings save performs URL parsing and unsafe-address validation without sending a request.
- HTTP delivery uses `wp_safe_remote_post()` with redirects disabled, a ten-second timeout, and a 64 KB response limit.
- The custom `sqm_every_minute` schedule runs `sqm_delivery_worker`; activation checks for an existing event before scheduling.
- Schema upgrades run idempotently and preserve existing requests.

## Test strategy

- Unit tests cover field rules, transition tables, CSV neutralization, canonical payloads, signatures, retry classification, and backoff.
- Integration tests cover activation, database upgrades, capability grant, private comment exclusion, CPT metadata authorization, atomic submission-token claims, cron scheduling, leasing, enqueue recovery, unsafe URLs, and uninstall options.
- HTTP tests use WordPress request interception and fixture responses.
- The manual acceptance script covers valid submission, invalid submission, filtering, detail review, notes, status changes, CSV authorization, delivery capture, and one retry.
- Static checks include PHP syntax, PHPCS with WordPress Coding Standards, and Plugin Check.

## Implementation constraints

- Use namespaces and PSR-4 autoloading for plugin classes.
- Keep WordPress calls at adapters or controllers where practical.
- Add no production framework beyond WordPress and Composer autoloading.
- Use translation functions with one text domain.
- Treat screenshots and demo data as public artifacts.

## References

- WordPress Developer Resources: https://developer.wordpress.org/plugins/
- WordPress Common APIs Handbook security guidance: https://developer.wordpress.org/apis/security/
