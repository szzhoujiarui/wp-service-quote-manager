# Project Overview

## Purpose

WP Service Quote Manager is a standalone WordPress plugin demo for small service businesses. It proves that a developer can implement a secure customer-facing form, a practical WordPress administration workflow, and reliable outbound webhook delivery in a bounded project.

## Users

- Website visitor: submits a service quote request.
- Quote manager: reviews, filters, updates, annotates, and exports requests.
- Site administrator: configures services, webhook delivery, and plugin cleanup.
- External system: receives a signed request-created webhook.

## Core scope

- Shortcode-rendered quote request form.
- Private quote-request records and explicit workflow statuses.
- Administrator list, detail, notes, filters, and CSV export.
- Asynchronous signed webhooks with bounded retries and redacted logs.
- Deterministic local environment, focused automated tests, screenshots, and demo script.

## Scope boundary

- No payment processing.
- No customer accounts or customer portal.
- No PDF generation.
- No CRM-specific connector.
- No theme or page-builder dependency.
- No REST API in the MVP; a REST adapter is a later extension.
- No automated browser suite in the MVP; acceptance uses a scripted walkthrough.
- No privacy exporter, privacy eraser, or automatic retention policy in the MVP.
- No production service-level or compliance claim.

## Success criteria

The repository is complete when a new developer can start the documented local environment, install the plugin, execute the visitor-to-manager workflow, inspect a signed webhook, run all checks, and reproduce the portfolio screenshots without undocumented setup.
