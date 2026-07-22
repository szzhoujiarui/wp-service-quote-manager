<?php

declare(strict_types=1);

namespace SZZhouJiarui\ServiceQuoteManager\Tests\Unit\Domain;

use PHPUnit\Framework\TestCase;
use SZZhouJiarui\ServiceQuoteManager\Domain\DeliveryJob;

class DeliveryJobTest extends TestCase {
    
    public function testCanBeCreatedWithValidData(): void {
        $job = new DeliveryJob(
            id: 1,
            deliveryUuid: 'test-uuid-123',
            requestId: 100,
            event: 'quote_request.created',
            payload: ['test' => 'data'],
            attemptCount: 0,
            state: DeliveryJob::STATE_PENDING
        );
        
        $this->assertEquals(1, $job->getId());
        $this->assertEquals('test-uuid-123', $job->getDeliveryUuid());
        $this->assertEquals(100, $job->getRequestId());
        $this->assertEquals('quote_request.created', $job->getEvent());
        $this->assertEquals(0, $job->getAttemptCount());
        $this->assertEquals(DeliveryJob::STATE_PENDING, $job->getState());
    }
    
    public function testCanClaimDueJob(): void {
        $job = new DeliveryJob(
            id: 1,
            deliveryUuid: 'test-uuid-123',
            requestId: 100,
            event: 'quote_request.created',
            payload: ['test' => 'data'],
            attemptCount: 0,
            state: DeliveryJob::STATE_PENDING,
            nextAttemptAt: new \DateTime('-1 hour')
        );
        
        $this->assertTrue($job->canBeClaimed());
        
        $job->claim();
        
        $this->assertEquals(DeliveryJob::STATE_PROCESSING, $job->getState());
        $this->assertNotNull($job->getLeaseExpiresAt());
    }
    
    public function testCanMarkAsDelivered(): void {
        $job = new DeliveryJob(
            id: 1,
            deliveryUuid: 'test-uuid-123',
            requestId: 100,
            event: 'quote_request.created',
            payload: ['test' => 'data'],
            attemptCount: 1,
            state: DeliveryJob::STATE_PROCESSING
        );
        
        $job->markDelivered(200);
        
        $this->assertEquals(DeliveryJob::STATE_DELIVERED, $job->getState());
        $this->assertEquals(200, $job->getHttpStatus());
        $this->assertTrue($job->isTerminal());
    }
    
    public function testCanMarkAsFailed(): void {
        $job = new DeliveryJob(
            id: 1,
            deliveryUuid: 'test-uuid-123',
            requestId: 100,
            event: 'quote_request.created',
            payload: ['test' => 'data'],
            attemptCount: 1,
            state: DeliveryJob::STATE_PROCESSING
        );
        
        $job->markFailed(500, 'server_error');
        
        $this->assertEquals(DeliveryJob::STATE_FAILED, $job->getState());
        $this->assertEquals(500, $job->getHttpStatus());
        $this->assertEquals('server_error', $job->getErrorCode());
        $this->assertTrue($job->isTerminal());
    }
    
    public function testCanScheduleRetry(): void {
        $job = new DeliveryJob(
            id: 1,
            deliveryUuid: 'test-uuid-123',
            requestId: 100,
            event: 'quote_request.created',
            payload: ['test' => 'data'],
            attemptCount: 1,
            state: DeliveryJob::STATE_PROCESSING
        );
        
        $job->scheduleRetry();
        
        $this->assertEquals(DeliveryJob::STATE_PENDING, $job->getState());
        $this->assertEquals(2, $job->getAttemptCount());
        $this->assertNotNull($job->getNextAttemptAt());
    }
    
    public function testCannotScheduleRetryAfterMaxAttempts(): void {
        $job = new DeliveryJob(
            id: 1,
            deliveryUuid: 'test-uuid-123',
            requestId: 100,
            event: 'quote_request.created',
            payload: ['test' => 'data'],
            attemptCount: 4,
            state: DeliveryJob::STATE_PROCESSING
        );
        
        $this->expectException(\RuntimeException::class);
        $job->scheduleRetry();
    }
    
    public function testCanCheckIfRetryable(): void {
        $job = new DeliveryJob(
            id: 1,
            deliveryUuid: 'test-uuid-123',
            requestId: 100,
            event: 'quote_request.created',
            payload: ['test' => 'data'],
            attemptCount: 1,
            state: DeliveryJob::STATE_PROCESSING
        );
        
        $this->assertTrue($job->canRetry());
        
        $job->markDelivered(200);
        $this->assertFalse($job->canRetry());
    }
    
    public function testCanConvertToArray(): void {
        $job = new DeliveryJob(
            id: 1,
            deliveryUuid: 'test-uuid-123',
            requestId: 100,
            event: 'quote_request.created',
            payload: ['test' => 'data'],
            attemptCount: 0,
            state: DeliveryJob::STATE_PENDING
        );
        
        $array = $job->toArray();
        
        $this->assertIsArray($array);
        $this->assertEquals(1, $array['id']);
        $this->assertEquals('test-uuid-123', $array['delivery_uuid']);
        $this->assertEquals(100, $array['request_id']);
    }
    
    public function testCanBeCreatedFromArray(): void {
        $data = [
            'id'               => 1,
            'delivery_uuid'    => 'test-uuid-123',
            'request_id'       => 100,
            'event'            => 'quote_request.created',
            'payload'          => ['test' => 'data'],
            'attempt_count'    => 0,
            'state'            => 'pending',
            'next_attempt_at'  => null,
            'lease_expires_at' => null,
            'http_status'      => null,
            'error_code'       => null,
            'created_at'       => '2026-07-22 10:00:00',
            'updated_at'       => '2026-07-22 10:00:00',
        ];
        
        $job = DeliveryJob::fromArray($data);
        
        $this->assertEquals(1, $job->getId());
        $this->assertEquals('test-uuid-123', $job->getDeliveryUuid());
        $this->assertEquals(100, $job->getRequestId());
    }
}