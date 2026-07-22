const { test, expect } = require('@playwright/test');

test('Webhook capture service health check', async ({ request }) => {
  const response = await request.get('http://localhost:3001/health');
  expect(response.ok()).toBeTruthy();
  const data = await response.json();
  expect(data.status).toBe('ok');
});

test('Webhook capture endpoint works', async ({ request }) => {
  const payload = {
    event: 'test',
    data: { message: 'Hello from Playwright' }
  };
  
  const response = await request.post('http://localhost:3001/webhook', {
    data: payload,
    headers: {
      'Content-Type': 'application/json'
    }
  });
  
  expect(response.ok()).toBeTruthy();
  const data = await response.json();
  expect(data.success).toBe(true);
  expect(data.id).toBeGreaterThan(0);
});