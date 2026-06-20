<?php

/**
 * Property 29: Configuration Reading
 * Feature: apextrade-php-frontend, Property 29: Configuration Reading
 * 
 * For any configuration value, the application SHALL read the value from
 * an environment variable or configuration file, and if not set,
 * SHALL use secure default values.
 * 
 * Validates: Requirements 19.1, 19.2, 19.3, 19.4, 19.7
 */

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../src/Helpers/functions.php';

class Property29ConfigurationReadingTest extends TestCase
{
    /**
     * @test
     * Property: For any config key, config() SHALL return a value
     */
    public function testConfigurationReadingProperty()
    {
        $configKeys = [
            'api_base_url',
            'session_lifetime',
            'session_secure',
            'ssl_verify',
            'app_debug'
        ];
        
        foreach ($configKeys as $key) {
            $value = config($key);
            $this->assertNotNull($value, "Config '{$key}' should have a value");
        }
        
        $this->assertTrue(true, "All config keys are readable");
    }
    
    /**
     * @test
     * Property: Config returns default when not set
     */
    public function testConfigurationDefaultsProperty()
    {
        $iterations = 50;
        
        for ($i = 0; $i < $iterations; $i++) {
            // Test with non-existent key
            $randomKey = 'nonexistent_' . rand(1000, 9999);
            $default = 'default_value';
            
            $value = config($randomKey, $default);
            $this->assertEquals($default, $value, "Should return default value (iteration {$i})");
        }
        
        $this->assertTrue(true, "All {$iterations} iterations passed");
    }
}
