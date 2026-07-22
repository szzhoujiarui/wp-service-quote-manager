<?php

declare(strict_types=1);

namespace SZZhouJiarui\ServiceQuoteManager\Tests\Unit\Webhook;

use PHPUnit\Framework\TestCase;
use SZZhouJiarui\ServiceQuoteManager\Domain\WebhookPayload;
use SZZhouJiarui\ServiceQuoteManager\Webhook\WebhookSigner;

class WebhookPayloadTest extends TestCase {
    
    public function testCanCreatePayload(): void {
        $payload = WebhookPayload::fromRequest(
            'quote_request.created',
            'test-uuid-123',
            [
                'reference' => 'SQM-12345678',
                'name'      => 'John Doe',
                'email'     => 'john@example.com',
            ]
        );
        
        $this->assertEquals('quote_request.created', $payload->getEvent());
        $this->assertEquals('test-uuid-123', $payload->getDeliveryId());
        $this->assertNotEmpty($payload->getRawJson());
    }
    
    public function testCanSignPayload(): void {
        $payload = WebhookPayload::fromRequest(
            'quote_request.created',
            'test-uuid-123',
            [
                'reference' => 'SQM-12345678',
                'name'      => 'John Doe',
                'email'     => 'john@example.com',
            ]
        );
        
        $secret = 'test-secret-key';
        $payload->sign($secret);
        
        $signature = $payload->getSignature();
        
        $this->assertNotEmpty($signature);
        $this->assertStringStartsWith('sha256=', $signature);
    }
    
    public function testCanGetHeaders(): void {
        $payload = WebhookPayload::fromRequest(
            'quote_request.created',
            'test-uuid-123',
            [
                'reference' => 'SQM-12345678',
                'name'      => 'John Doe',
                'email'     => 'john@example.com',
            ]
        );
        
        $secret = 'test-secret-key';
        $payload->sign($secret);
        
        $headers = $payload->getHeaders();
        
        $this->assertArrayHasKey('Content-Type', $headers);
        $this->assertArrayHasKey('X-SQM-Event', $headers);
        $this->assertArrayHasKey('X-SQM-Delivery', $headers);
        $this->assertArrayHasKey('X-SQM-Timestamp', $headers);
        $this->assertArrayHasKey('X-SQM-Signature', $headers);
        
        $this->assertEquals('application/json', $headers['Content-Type']);
        $this->assertEquals('quote_request.created', $headers['X-SQM-Event']);
        $this->assertEquals('test-uuid-123', $headers['X-SQM-Delivery']);
    }
    
    public function testCanVerifySignature(): void {
        $signer = new WebhookSigner();
        
        $payload = '{"test":"data"}';
        $secret = 'test-secret-key';
        $timestamp = time();
        
        $signature = $signer->sign($payload, $secret, $timestamp);
        
        $this->assertTrue($signer->verify($payload, $secret, $timestamp, $signature));
        $this->assertFalse($signer->verify($payload, $secret, $timestamp, 'invalid-signature'));
    }
}