# Interfaces

## Shortcode

`[service_quote_form]` renders one quote request form. The shortcode accepts no behavioral attributes in version 1.

Required visitor fields:

| Field | Type | Rules |
| --- | --- | --- |
| `name` | string | 2-100 trimmed characters |
| `email` | string | Valid email, maximum 254 characters |
| `service_type` | enum | One configured service identifier |
| `budget_range` | enum | `under-1000`, `1000-4999`, `5000-plus`, `unsure` |
| `desired_start_date` | date | ISO date, today or later |
| `message` | string | 20-2000 trimmed characters |
| `consent` | boolean | Must be true |

Optional visitor field: `company`, maximum 120 trimmed characters.

## Request workflow

Allowed transitions:

```text
new -> contacted
new -> closed
contacted -> qualified
contacted -> closed
qualified -> closed
```

Every transition records timestamp, actor user ID, previous status, next status, and an optional plain-text reason of at most 500 characters. `closed` is terminal in the MVP.

## Settings

One non-autoloaded option, `sqm_settings`, stores:

| Field | Default | Validation |
| --- | --- | --- |
| `services` | Consultation, Web Development, Automation Integration | 1-20 unique slug/label pairs; labels 2-80 characters |
| `webhook_enabled` | `false` | Boolean |
| `webhook_url` | Empty | HTTPS URL passing format and unsafe-address validation without a network request |
| `webhook_secret` | Generated when webhook is first enabled | 32 random bytes represented as 64 hex characters; masked after save |
| `delete_data_on_uninstall` | `false` | Boolean confirmed by administrator |

Settings save requires `manage_service_quotes` and an action-specific nonce. Enabling the webhook requires a valid URL and secret. A separate regenerate action replaces the secret after explicit confirmation.

## Webhook

MVP event: `quote_request.created`.

Headers:

- `Content-Type: application/json`
- `X-SQM-Event`: event name
- `X-SQM-Delivery`: immutable delivery UUID
- `X-SQM-Timestamp`: Unix timestamp
- `X-SQM-Signature`: `sha256=<hex digest>`

The signed input is `<timestamp>.<raw-json-body>`. The version 1 payload contains `schema_version`, `event`, `delivery_id`, `occurred_at`, and `request`. `request` contains `reference`, `name`, `email`, `company`, `service_type`, `budget_range`, `desired_start_date`, `message`, and `status`. Secrets and internal notes are excluded.

Delivery semantics are at least once. The receiver uses `X-SQM-Delivery` as its idempotency key. The worker schedules retries no earlier than 1, 5, and 30 minutes after failures; WP-Cron executes each due attempt on the next worker run.

## CSV export

The export uses UTF-8 with BOM and RFC 4180 quoting. Column order is `reference`, `created_at`, `name`, `email`, `company`, `service_type`, `budget_range`, `desired_start_date`, `status`, and `message`. Values beginning with `=`, `+`, `-`, `@`, tab, or carriage return receive a leading apostrophe. The action requires `manage_service_quotes` and a nonce, sets no-cache headers, streams the active filter set, and returns `sqm_export_limit` when more than 5,000 records match.

## Persistence dictionary

The CPT is `sqm_request` with `public=false`, `publicly_queryable=false`, `show_ui=false`, `show_in_rest=false`, and `exclude_from_search=true`. The plugin provides independent admin list and detail pages gated by `manage_service_quotes`. Activation grants that capability to the `administrator` role; uninstall removes that grant.

| Meta key | Type | Single | Rule |
| --- | --- | --- | --- |
| `_sqm_reference` | string | yes | Immutable UUID-derived public reference |
| `_sqm_name` | string | yes | 2-100 characters |
| `_sqm_email` | string | yes | Sanitized valid email |
| `_sqm_company` | string | yes | 0-120 characters |
| `_sqm_service_type` | string | yes | Configured service slug |
| `_sqm_budget_range` | string | yes | Documented enum |
| `_sqm_desired_start_date` | string | yes | ISO date |
| `_sqm_message` | string | yes | 20-2000 characters |
| `_sqm_status` | string | yes | `new`, `contacted`, `qualified`, or `closed` |
| `_sqm_submission_token` | string | yes | Unique consumed form token |
| `_sqm_webhook_state` | string | yes | `disabled`, `pending`, `queued`, `delivered`, or `failed` |

Every meta key uses a field-specific `sanitize_callback`, an `auth_callback` requiring `manage_service_quotes`, and `show_in_rest=false`.

For both private comment types, `comment_post_ID` is the Request ID, `user_id` is the acting manager, and `comment_date_gmt` is the event time. `sqm_status_history` stores the optional plain-text reason in `comment_content` and stores `previous_status` and `next_status` as comment meta. `sqm_internal_note` stores the note in `comment_content`. Plugin queries exclude both types from public comments, default comment counts, feeds, REST output, and the standard Comments admin screen. Plugin code provides no update or delete action for status history.

`{$wpdb->prefix}sqm_submission_tokens` contains token hash, expiry, consumed time, and Request ID. Token hash is unique. Form rendering inserts a token expiring after 30 minutes; submission atomically claims an unconsumed token before Request creation; failed Request creation releases the claim once.

## Delivery states

Delivery Job state uses `pending -> processing -> pending | delivered | failed`. Attempt count starts at zero and increments immediately before each HTTP request. A due `pending` job or `processing` job with an expired lease can be claimed. Attempt four transitions to `failed` after a retryable failure.

Request webhook state uses `disabled`, `pending`, `queued`, `delivered`, or `failed`. A valid enabled webhook starts at `pending`, successful job insertion sets `queued`, and terminal Job state updates the corresponding Request state. The unique `(request_id, event)` key makes enqueue recovery idempotent.
