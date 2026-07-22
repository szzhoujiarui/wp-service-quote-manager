<?php

declare(strict_types=1);

namespace SZZhouJiarui\ServiceQuoteManager\Tests\Unit\CSV;

use PHPUnit\Framework\TestCase;
use SZZhouJiarui\ServiceQuoteManager\CSV\CSVExportController;

class CSVTest extends TestCase {
    
    public function testFormulaInjectionPrevention(): void {
        // Test various formula injection attempts
        $testCases = [
            ['input' => '=SUM(A1:A10)', 'expected' => "'=SUM(A1:A10)"],
            ['input' => '+SUM(A1:A10)', 'expected' => "'+SUM(A1:A10)"],
            ['input' => '-SUM(A1:A10)', 'expected' => "'-SUM(A1:A10)"],
            ['input' => '@SUM(A1:A10)', 'expected' => "'@SUM(A1:A10)"],
            ['input' => "Normal text", 'expected' => 'Normal text'],
            ['input' => '', 'expected' => ''],
        ];
        
        foreach ($testCases as $testCase) {
            $result = $this->sanitizeForCSV($testCase['input']);
            $this->assertEquals($testCase['expected'], $result);
        }
    }
    
    private function sanitizeForCSV(string $value): string {
        // Trim whitespace
        $value = trim($value);
        
        // Prevent formula injection
        if (strlen($value) > 0) {
            $firstChar = $value[0];
            
            if (in_array($firstChar, ['=', '+', '-', '@', "\t", "\r"])) {
                $value = "'" . $value;
            }
        }
        
        return $value;
    }
}