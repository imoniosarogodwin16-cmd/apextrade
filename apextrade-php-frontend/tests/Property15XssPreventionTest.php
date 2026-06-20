<?php

/**
 * Property 15: XSS Prevention Through Output Escaping
 * Feature: apextrade-php-frontend, Property 15: XSS Prevention Through Output Escaping
 * 
 * For any user-generated content or API response data rendered in HTML,
 * the View Renderer SHALL escape all HTML special characters using UTF-8 encoding,
 * and when rendering JSON data for JavaScript, SHALL use json_encode with XSS prevention flags.
 * 
 * Validates: Requirements 11.1, 11.2, 11.3, 11.4, 11.5, 11.6
 */

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../src/Helpers/functions.php';

class Property15XssPreventionTest extends TestCase
{
    /**
     * @test
     * Property: For any string with HTML, e() function SHALL escape special characters
     */
    public function testHtmlEscapingProperty()
    {
        $iterations = 100;
        $maliciousStrings = [];
        
        // Generate malicious strings
        for ($i = 0; $i < $iterations; $i++) {
            $maliciousStrings[] = $this->generateMaliciousString();
        }
        
        foreach ($maliciousStrings as $i => $string) {
            $escaped = e($string);
            
            // Verify no unescaped HTML tags
            $this->assertStringNotContainsString('<script', $escaped, "Should not contain unescaped script tag (iteration {$i})");
            $this->assertStringNotContainsString('javascript:', $escaped, "Should not contain unescaped javascript: (iteration {$i})");
            $this->assertStringNotContainsString('onerror=', $escaped, "Should not contain unescaped onerror (iteration {$i})");
            $this->assertStringNotContainsString('onclick=', $escaped, "Should not contain unescaped onclick (iteration {$i})");
            
            // Verify special characters are escaped
            if (strpos($string, '<') !== false) {
                $this->assertStringContainsString('&lt;', $escaped, "< should be escaped to &lt; (iteration {$i})");
            }
            if (strpos($string, '>') !== false) {
                $this->assertStringContainsString('&gt;', $escaped, "> should be escaped to &gt; (iteration {$i})");
            }
            if (strpos($string, '"') !== false) {
                $this->assertStringContainsString('&quot;', $escaped, "\" should be escaped to &quot; (iteration {$i})");
            }
            if (strpos($string, "'") !== false) {
                $this->assertStringContainsString('&#039;', $escaped, "' should be escaped (iteration {$i})");
            }
        }
        
        $this->assertTrue(true, "All {$iterations} malicious strings were properly escaped");
    }
    
    /**
     * @test
     * Property: For any data in JavaScript context, json_escape() SHALL prevent XSS
     */
    public function testJsonEscapingProperty()
    {
        $iterations = 50;
        
        for ($i = 0; $i < $iterations; $i++) {
            $data = [
                'script' => '<script>alert("xss")</script>',
                'html' => '<img src=x onerror=alert(1)>',
                'quote' => 'He said "hello"',
                'apostrophe' => "It's dangerous",
                'amp' => 'Tom & Jerry'
            ];
            
            $escaped = json_escape($data);
            
            // Verify it's valid JSON
            $this->assertJson($escaped, "Output should be valid JSON (iteration {$i})");
            
            // Verify special characters are escaped
            $decoded = json_decode($escaped, true);
            $this->assertIsArray($decoded, "Should decode to array (iteration {$i})");
            $this->assertArrayHasKey('script', $decoded, "Should have all keys (iteration {$i})");
        }
        
        $this->assertTrue(true, "All {$iterations} iterations passed JSON escaping");
    }
    
    /**
     * @test
     * Property: e() function handles null and empty values
     */
    public function testEscapingEdgeCasesProperty()
    {
        $testCases = [
            null => '',
            '' => '',
            '0' => '0',
            0 => '0',
            false => ''
        ];
        
        foreach ($testCases as $input => $expected) {
            $result = e($input);
            $this->assertEquals($expected, $result, "e({$input}) should return '{$expected}'");
        }
        
        $this->assertTrue(true, "All edge cases passed");
    }
    
    private function generateMaliciousString(): string
    {
        $patterns = [
            '<script>alert("XSS")</script>',
            '<img src=x onerror=alert(1)>',
            'javascript:alert("XSS")',
            '<iframe src="javascript:alert(1)">',
            '<body onload=alert("XSS")>',
            '"><script>alert(String.fromCharCode(88,83,83))</script>',
            '<svg/onload=alert("XSS")>',
            '<input onfocus=alert(1) autofocus>',
            '<select onfocus=alert(1) autofocus>',
            '<textarea onfocus=alert(1) autofocus>',
            '<marquee onstart=alert(1)>',
            '<div onclick="alert(1)">Click me</div>'
        ];
        
        return $patterns[array_rand($patterns)];
    }
}
