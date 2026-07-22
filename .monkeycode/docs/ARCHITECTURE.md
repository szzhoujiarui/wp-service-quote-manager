# Architecture

## Context

The plugin owns quote intake and qualification inside one WordPress installation. WordPress provides rendering hooks, authentication, authorization, persistence, scheduling, HTTP delivery, and administration surfaces.

```mermaid
flowchart LR
    Visitor[Website visitor] --> Form[Quote form shortcode]
    Form --> Intake[Submission service]
    Intake --> RequestStore[Private request records]
    Manager[Quote manager] --> Admin[Admin screens]
    Admin --> RequestStore
    Intake --> Queue[Webhook job store]
    Queue --> Worker[WP-Cron delivery worker]
    Worker --> External[External webhook receiver]
```

## Modules

| Module | Responsibility |
| --- | --- |
| Bootstrap | Constants, activation, deactivation, uninstall, dependency wiring |
| Domain | Request fields, statuses, transitions, and validation rules |
| Public form | Shortcode rendering, nonce verification, spam controls, submission feedback |
| Repository | Request metadata and webhook job persistence |
| Admin | List table, detail view, status changes, notes, settings, and CSV export |
| Webhooks | Canonical payloads, HMAC signatures, scheduling, retries, and delivery logs |
| Lifecycle | Activation, deactivation, schema upgrade, and optional uninstall cleanup |

## Persistence

Quote requests use a non-public custom post type with registered metadata. Status history and internal notes use private comments with dedicated comment types. Webhook jobs use a dedicated table because attempts, leases, next-run timestamps, and terminal delivery states require queryable operational data. Activation creates or upgrades the table with a stored schema version.

## Security boundaries

- Public submission verifies a nonce, a honeypot, and a transient-based rate limit.
- Administrator actions require `manage_service_quotes` and action-specific nonces.
- Output is escaped at rendering time; input is unslashed, sanitized, then validated.
- Webhooks use HTTPS URLs and an HMAC-SHA256 signature over the exact JSON body.
- Logs exclude message bodies, secrets, raw IP addresses, and full email addresses.

## MVP and extensions

The 3-5 day MVP includes the shortcode form, private request records, admin list/detail, status history, internal notes, CSV export, settings, one `quote_request.created` webhook, bounded retries, unit tests, integration tests, and a manual acceptance script. A REST API, status-change webhooks, privacy exporter/eraser integration, automated browser tests, and retention automation are later extensions.

## Compatibility target

The primary test matrix is WordPress 6.8, PHP 8.3, and MariaDB 10.11. Compatibility checks cover WordPress 6.5 with PHP 8.1 and WordPress 6.8 with PHP 8.4. Browser acceptance uses the current Chromium release installed by the selected test environment.
