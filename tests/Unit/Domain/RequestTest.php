<?php

declare(strict_types=1);

namespace SZZhouJiarui\ServiceQuoteManager\Tests\Unit\Domain;

use PHPUnit\Framework\TestCase;
use SZZhouJiarui\ServiceQuoteManager\Domain\Request;

class RequestTest extends TestCase {
    
    public function testCanBeCreatedWithValidData(): void {
        $request = new Request(
            id: 1,
            reference: 'SQM-12345678',
            name: 'John Doe',
            email: 'john@example.com',
            company: 'Example Corp',
            serviceType: 'consultation',
            budgetRange: 'under-1000',
            desiredStartDate: '2026-08-01',
            message: 'This is a test message for the quote request.',
            status: 'new'
        );
        
        $this->assertEquals(1, $request->getId());
        $this->assertEquals('SQM-12345678', $request->getReference());
        $this->assertEquals('John Doe', $request->getName());
        $this->assertEquals('john@example.com', $request->getEmail());
        $this->assertEquals('Example Corp', $request->getCompany());
        $this->assertEquals('consultation', $request->getServiceType());
        $this->assertEquals('under-1000', $request->getBudgetRange());
        $this->assertEquals('2026-08-01', $request->getDesiredStartDate());
        $this->assertEquals('This is a test message for the quote request.', $request->getMessage());
        $this->assertEquals('new', $request->getStatus());
    }
    
    public function testCanTransitionToAllowedStatus(): void {
        $request = new Request(
            id: 1,
            reference: 'SQM-12345678',
            name: 'John Doe',
            email: 'john@example.com',
            company: 'Example Corp',
            serviceType: 'consultation',
            budgetRange: 'under-1000',
            desiredStartDate: '2026-08-01',
            message: 'This is a test message for the quote request.',
            status: 'new'
        );
        
        $this->assertTrue($request->canTransitionTo('contacted'));
        $this->assertTrue($request->canTransitionTo('closed'));
        $this->assertFalse($request->canTransitionTo('qualified'));
    }
    
    public function testCanPerformValidTransition(): void {
        $request = new Request(
            id: 1,
            reference: 'SQM-12345678',
            name: 'John Doe',
            email: 'john@example.com',
            company: 'Example Corp',
            serviceType: 'consultation',
            budgetRange: 'under-1000',
            desiredStartDate: '2026-08-01',
            message: 'This is a test message for the quote request.',
            status: 'new'
        );
        
        $request->transitionTo('contacted');
        $this->assertEquals('contacted', $request->getStatus());
    }
    
    public function testCannotPerformInvalidTransition(): void {
        $request = new Request(
            id: 1,
            reference: 'SQM-12345678',
            name: 'John Doe',
            email: 'john@example.com',
            company: 'Example Corp',
            serviceType: 'consultation',
            budgetRange: 'under-1000',
            desiredStartDate: '2026-08-01',
            message: 'This is a test message for the quote request.',
            status: 'new'
        );
        
        $this->expectException(\InvalidArgumentException::class);
        $request->transitionTo('qualified');
    }
    
    public function testCanConvertToArray(): void {
        $request = new Request(
            id: 1,
            reference: 'SQM-12345678',
            name: 'John Doe',
            email: 'john@example.com',
            company: 'Example Corp',
            serviceType: 'consultation',
            budgetRange: 'under-1000',
            desiredStartDate: '2026-08-01',
            message: 'This is a test message for the quote request.',
            status: 'new'
        );
        
        $array = $request->toArray();
        
        $this->assertIsArray($array);
        $this->assertEquals(1, $array['id']);
        $this->assertEquals('SQM-12345678', $array['reference']);
        $this->assertEquals('John Doe', $array['name']);
    }
    
    public function testCanBeCreatedFromArray(): void {
        $data = [
            'id'                 => 1,
            'reference'          => 'SQM-12345678',
            'name'               => 'John Doe',
            'email'              => 'john@example.com',
            'company'            => 'Example Corp',
            'service_type'       => 'consultation',
            'budget_range'       => 'under-1000',
            'desired_start_date' => '2026-08-01',
            'message'            => 'This is a test message for the quote request.',
            'status'             => 'new',
            'submission_token'   => 'token123',
            'webhook_state'      => 'disabled',
            'created_at'         => '2026-07-22 10:00:00',
            'updated_at'         => '2026-07-22 10:00:00',
        ];
        
        $request = Request::fromArray($data);
        
        $this->assertEquals(1, $request->getId());
        $this->assertEquals('SQM-12345678', $request->getReference());
        $this->assertEquals('John Doe', $request->getName());
    }
    
    public function testCanGetAllowedTransitions(): void {
        $request = new Request(
            id: 1,
            reference: 'SQM-12345678',
            name: 'John Doe',
            email: 'john@example.com',
            company: 'Example Corp',
            serviceType: 'consultation',
            budgetRange: 'under-1000',
            desiredStartDate: '2026-08-01',
            message: 'This is a test message for the quote request.',
            status: 'new'
        );
        
        $transitions = $request->getAllowedTransitions();
        
        $this->assertContains('contacted', $transitions);
        $this->assertContains('closed', $transitions);
        $this->assertNotContains('qualified', $transitions);
    }
    
    public function testCanCheckIfTerminal(): void {
        $request = new Request(
            id: 1,
            reference: 'SQM-12345678',
            name: 'John Doe',
            email: 'john@example.com',
            company: 'Example Corp',
            serviceType: 'consultation',
            budgetRange: 'under-1000',
            desiredStartDate: '2026-08-01',
            message: 'This is a test message for the quote request.',
            status: 'closed'
        );
        
        $this->assertTrue($request->isTerminal());
    }
}