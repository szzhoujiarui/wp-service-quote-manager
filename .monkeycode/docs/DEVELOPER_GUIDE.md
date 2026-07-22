# Developer Guide

## Handoff rules

- Implement only requirements present in the approved specification.
- Keep the plugin independent from themes, page builders, WooCommerce, and external plugins.
- Use WordPress APIs before adding third-party runtime dependencies.
- Keep secrets and personal data out of fixtures, screenshots, logs, and commits.
- Record exact tool versions and verification output in the README.

## Planned local environment

Use a repository-owned Docker Compose environment containing WordPress 6.8, PHP 8.3, MariaDB 10.11, and a local webhook capture service. Compatibility jobs may override the documented image tags. The environment must initialize from documented commands and use placeholder credentials.

## Planned quality gates

- PHP syntax check and WordPress Coding Standards through PHPCS.
- PHPUnit unit tests for domain rules and payload signing.
- WordPress integration tests for persistence, permissions, scheduling, delivery leasing, and uninstall behavior.
- Scripted manual browser acceptance for submission and manager workflow.
- Plugin Check with documented results.
- Manual responsive and keyboard pass for public and admin surfaces.

## Delivery artifacts

- Installable plugin ZIP built from tracked source.
- Seed command or fixture for deterministic sample requests.
- Example webhook receiver and signed-payload verification evidence.
- English README, architecture diagram, screenshots, and a two-minute demo script.
- Verification commands and recorded results.

## Implementation order

The future task list must proceed through environment, domain rules, persistence, form, administration, settings, CSV, webhooks, tests, documentation, and final acceptance. Each task must include its own test and completion evidence. REST work belongs to a separate extension plan.
