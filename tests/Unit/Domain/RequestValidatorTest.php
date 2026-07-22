<?php

declare(strict_types=1);

namespace SZZhouJiarui\ServiceQuoteManager\Tests\Unit\Domain;

use PHPUnit\Framework\TestCase;
use SZZhouJiarui\ServiceQuoteManager\Domain\RequestValidator;

class RequestValidatorTest extends TestCase {
    
    private RequestValidator $validator;
    
    protected function setUp(): void {
        $this->validator = new RequestValidator();
    }
    
    public function testValidDataPassesValidation(): void {
        $data = [
            'name'               => 'John Doe',
            'email'              => 'john@example.com',
            'company'            => 'Example Corp',
            'service_type'       => 'consultation',
            'budget_range'       => 'under-1000',
            'desired_start_date' => date('Y-m-d', strtotime('+1 day')),
            'message'            => 'This is a test message for the quote request.',
            'consent'            => true,
        ];
        
        $errors = $this->validator->validate($data);
        
        $this->assertEmpty($errors);
    }
    
    public function testMissingNameFailsValidation(): void {
        $data = [
            'name'               => '',
            'email'              => 'john@example.com',
            'service_type'       => 'consultation',
            'message'            => 'This is a test message for the quote request.',
            'consent'            => true,
        ];
        
        $errors = $this->validator->validate($data);
        
        $this->assertArrayHasKey('name', $errors);
    }
    
    public function testShortNameFailsValidation(): void {
        $data = [
            'name'               => 'J',
            'email'              => 'john@example.com',
            'service_type'       => 'consultation',
            'message'            => 'This is a test message for the quote request.',
            'consent'            => true,
        ];
        
        $errors = $this->validator->validate($data);
        
        $this->assertArrayHasKey('name', $errors);
    }
    
    public function testInvalidEmailFailsValidation(): void {
        $data = [
            'name'               => 'John Doe',
            'email'              => 'invalid-email',
            'service_type'       => 'consultation',
            'message'            => 'This is a test message for the quote request.',
            'consent'            => true,
        ];
        
        $errors = $this->validator->validate($data);
        
        $this->assertArrayHasKey('email', $errors);
    }
    
    public function testMissingServiceTypeFailsValidation(): void {
        $data = [
            'name'               => 'John Doe',
            'email'              => 'john@example.com',
            'service_type'       => '',
            'message'            => 'This is a test message for the quote request.',
            'consent'            => true,
        ];
        
        $errors = $this->validator->validate($data);
        
        $this->assertArrayHasKey('service_type', $errors);
    }
    
    public function testInvalidServiceTypeFailsValidation(): void {
        $data = [
            'name'               => 'John Doe',
            'email'              => 'john@example.com',
            'service_type'       => 'invalid_service',
            'message'            => 'This is a test message for the quote request.',
            'consent'            => true,
        ];
        
        $errors = $this->validator->validate($data);
        
        $this->assertArrayHasKey('service_type', $errors);
    }
    
    public function testShortMessageFailsValidation(): void {
        $data = [
            'name'               => 'John Doe',
            'email'              => 'john@example.com',
            'service_type'       => 'consultation',
            'message'            => 'Short',
            'consent'            => true,
        ];
        
        $errors = $this->validator->validate($data);
        
        $this->assertArrayHasKey('message', $errors);
    }
    
    public function testMissingConsentFailsValidation(): void {
        $data = [
            'name'               => 'John Doe',
            'email'              => 'john@example.com',
            'service_type'       => 'consultation',
            'message'            => 'This is a test message for the quote request.',
            'consent'            => false,
        ];
        
        $errors = $this->validator->validate($data);
        
        $this->assertArrayHasKey('consent', $errors);
    }
    
    public function testPastDateFailsValidation(): void {
        $data = [
            'name'               => 'John Doe',
            'email'              => 'john@example.com',
            'service_type'       => 'consultation',
            'desired_start_date' => date('Y-m-d', strtotime('-1 day')),
            'message'            => 'This is a test message for the quote request.',
            'consent'            => true,
        ];
        
        $errors = $this->validator->validate($data);
        
        $this->assertArrayHasKey('desired_start_date', $errors);
    }
}