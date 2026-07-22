# Demo Script - WP Service Quote Manager

## Overview

This script demonstrates the key features of the WP Service Quote Manager plugin in a 2-minute walkthrough.

## Prerequisites

- WordPress 6.8+ installed
- Plugin activated
- Services configured in settings

## Demo Steps

### Step 1: Public Form Submission (30 seconds)

1. Navigate to a page with `[service_quote_form]` shortcode
2. Fill in the form:
   - **Name**: Jane Smith
   - **Email**: jane@example.com
   - **Company**: Tech Solutions Inc
   - **Service**: Web Development
   - **Budget**: $1,000 - $4,999
   - **Start Date**: Next month
   - **Message**: We need a modern website for our business...
   - **Consent**: ✓
3. Submit the form
4. Show confirmation page with reference number

### Step 2: Admin Management (45 seconds)

1. Log in as administrator
2. Go to **Quote Manager** menu
3. Show the request list with filters:
   - Filter by status (New)
   - Filter by service (Web Development)
4. Click on the request to view details
5. Show request information:
   - Contact details
   - Service requirements
   - Message
6. Change status to "Contacted"
7. Add an internal note: "Called client, discussed requirements"
8. Show status history

### Step 3: CSV Export (15 seconds)

1. In the request list, click "Export CSV"
2. Show the downloaded CSV file:
   - UTF-8 encoding
   - Proper column order
   - Formula injection prevention (cells starting with =, +, -, @)

### Step 4: Webhook Delivery (30 seconds)

1. Go to **Quote Manager → Settings**
2. Show webhook configuration:
   - URL: https://webhook.site/your-unique-url
   - Secret: (masked)
3. Explain webhook features:
   - HMAC-SHA256 signing
   - Automatic retries (1, 5, 30 minutes)
   - At-least-once delivery

## Key Features Demonstrated

- ✅ Secure form submission with nonce and rate limiting
- ✅ Admin workflow with status transitions
- ✅ Internal notes and status history
- ✅ CSV export with formula injection prevention
- ✅ Signed webhook delivery with retries

## Technical Highlights

- **Domain-Driven Design**: Clear separation of concerns
- **WordPress Best Practices**: Hooks, capabilities, nonces
- **Security**: Input sanitization, output escaping, capability checks
- **Testing**: 31 unit tests with 85 assertions

## Questions?

Contact: szzhoujiarui