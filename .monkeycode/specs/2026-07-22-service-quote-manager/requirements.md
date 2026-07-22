# Requirements Document

## Introduction

WP Service Quote Manager is a small portfolio plugin that demonstrates secure WordPress/PHP delivery through a complete visitor-to-administrator quote intake workflow.

## Glossary

- **Plugin**: The WP Service Quote Manager WordPress plugin.
- **Visitor**: An unauthenticated website user submitting a quote request.
- **Quote Manager**: An authenticated user with `manage_service_quotes`.
- **Request**: A persisted service quote request.
- **Delivery Job**: A persisted outbound webhook attempt sequence.

## Requirement 1: Public intake

**User Story:** AS a Visitor, I want to submit structured project details, so that a service business can evaluate my request.

1. WHEN a page contains `[service_quote_form]`, the Plugin SHALL render every field in the Shortcode interface table with a visible label.
2. WHEN a Visitor submits fields satisfying the Shortcode interface rules, the Plugin SHALL persist one Request with status `new`.
3. WHEN a Request is persisted, the Plugin SHALL redirect to a confirmation view containing only the Request reference.
4. IF submitted fields fail validation, the Plugin SHALL identify each invalid field with a message of at most 160 characters.
5. IF submitted fields fail validation, the Plugin SHALL refill `name`, `email`, `company`, `service_type`, `budget_range`, `desired_start_date`, and `message` after output escaping.
6. WHEN a form token has produced a Request, the Plugin SHALL reject another submission using the same token for 30 minutes.
7. IF submission exceeds five attempts for the server-observed network address in ten minutes, the Plugin SHALL return `sqm_rate_limited` without persisting a Request.

## Requirement 2: Request management

**User Story:** AS a Quote Manager, I want to review and qualify Requests, so that follow-up work remains organized.

1. WHILE a user has `manage_service_quotes`, the Plugin SHALL provide a Request list with 20 records per page.
2. WHILE a user has `manage_service_quotes`, the Plugin SHALL provide a Request detail screen.
3. WHEN a Quote Manager applies status, service, budget, created-date, or keyword filters, the Plugin SHALL return matching Requests.
4. WHEN a Quote Manager selects a transition listed in the Request workflow interface, the Plugin SHALL persist the next status.
5. WHEN a status is persisted, the Plugin SHALL append one `sqm_status_history` comment with actor, previous status, next status, reason, and timestamp.
6. IF a user lacks `manage_service_quotes`, the Plugin SHALL terminate the management action with HTTP 403.

## Requirement 3: Notes and export

**User Story:** AS a Quote Manager, I want internal notes and filtered export, so that I can coordinate follow-up and analyze intake.

1. WHEN a Quote Manager adds a note of 1-2,000 plain-text characters, the Plugin SHALL append one `sqm_internal_note` comment with actor and timestamp.
2. WHEN a Quote Manager requests CSV export for at most 5,000 matches, the Plugin SHALL stream the active filter set in the CSV interface column order.
3. IF more than 5,000 Requests match an export, the Plugin SHALL return `sqm_export_limit` without producing a partial file.
4. WHEN a CSV cell begins with `=`, `+`, `-`, `@`, tab, or carriage return, the Plugin SHALL prefix the cell with an apostrophe.

## Requirement 4: Settings

**User Story:** AS a Site Administrator, I want bounded settings, so that I can configure intake and delivery safely.

1. WHEN a Site Administrator saves settings satisfying the Settings interface table, the Plugin SHALL persist `sqm_settings` with autoload disabled.
2. WHEN webhook delivery is enabled without a secret, the Plugin SHALL generate a 32-byte secret through `random_bytes()`.
3. WHEN settings render after a secret is stored, the Plugin SHALL display a masked secret value.
4. IF webhook delivery is enabled with an invalid URL, the Plugin SHALL return `sqm_invalid_webhook_url` without replacing saved settings.
5. WHEN a Site Administrator confirms secret regeneration, the Plugin SHALL replace the stored secret and display a one-time success notice.

## Requirement 5: Webhook delivery

**User Story:** AS a Site Administrator, I want signed webhooks, so that an external system can consume Request events reliably.

1. WHEN a Request is created while webhook delivery is enabled and valid, the Plugin SHALL enqueue one `quote_request.created` Delivery Job.
2. WHEN enqueue is repeated for the same delivery UUID, the Plugin SHALL reuse the existing Delivery Job.
3. WHEN a Delivery Job runs, the Plugin SHALL send the Webhook interface payload with the documented HMAC-SHA256 headers through `wp_safe_remote_post()`.
4. IF delivery receives HTTP 408, 429, 5xx, or a transport failure, the Plugin SHALL schedule the next attempt no earlier than the applicable 1, 5, or 30 minute delay.
5. IF attempt four fails, the Plugin SHALL mark the Delivery Job `failed` with HTTP status and a redacted error code.
6. WHEN the receiver returns HTTP 2xx, the Plugin SHALL mark the Delivery Job `delivered` and clear its lease.
7. WHEN a worker claims a due job, the Plugin SHALL set a five-minute lease through a conditional database update.
8. WHEN a job lease expires before completion, the Plugin SHALL make the Delivery Job eligible for another worker run.

## Requirement 6: Security

**User Story:** AS a Site Administrator, I want bounded data handling, so that the demo follows WordPress security conventions.

1. WHEN processing a public form mutation, the Plugin SHALL verify the form nonce and one-time submission token.
2. WHEN processing an administrator mutation, the Plugin SHALL verify an action-specific nonce and `manage_service_quotes`.
3. WHEN accepting input, the Plugin SHALL unslash, sanitize, and validate values according to the applicable interface table.
4. WHEN rendering dynamic values, the Plugin SHALL escape values for the destination context.
5. WHEN writing operational logs, the Plugin SHALL exclude secrets, message bodies, raw network identifiers, and full email addresses.
6. IF a webhook URL resolves to localhost, loopback, link-local, or a private network address, the Plugin SHALL return `sqm_unsafe_webhook_url` before delivery.

## Requirement 7: Lifecycle and evidence

**User Story:** AS a Developer, I want deterministic setup and tests, so that I can reproduce the portfolio evidence.

1. WHEN WordPress loads the Plugin, the Plugin SHALL register the CPT, metadata, and hooks idempotently.
2. WHEN the Plugin activates, the Plugin SHALL grant `manage_service_quotes` to the `administrator` role.
3. WHEN the Plugin activates, the Plugin SHALL create the submission-token and webhook-job tables idempotently.
4. WHEN the Plugin activates, the Plugin SHALL schedule one `sqm_delivery_worker` event at a one-minute interval.
5. WHEN the Plugin deactivates, the Plugin SHALL unschedule Plugin jobs while preserving Requests and settings.
6. WHEN `delete_data_on_uninstall` is true and uninstall runs, the Plugin SHALL remove Plugin-owned records, comments, options, the administrator capability grant, and tables.
7. WHEN the documented automated verification chain runs, the repository SHALL return pass or fail results for syntax, coding standards, unit tests, and integration tests.
8. WHEN the manual acceptance script runs, the reviewer SHALL record pass or fail evidence for form submission, management, CSV export, webhook delivery, and one retry.
