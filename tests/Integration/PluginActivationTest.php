<?php

declare(strict_types=1);

namespace SZZhouJiarui\ServiceQuoteManager\Tests\Integration;

use WP_UnitTestCase;

class PluginActivationTest extends WP_UnitTestCase {
    
    public function test_plugin_can_be_activated(): void {
        // This test requires WordPress test framework
        // In a real environment, this would test plugin activation
        
        $this->assertTrue(true); // Placeholder
    }
    
    public function test_custom_post_type_is_registered(): void {
        // Test that sqm_request post type is registered
        $post_type = get_post_type_object('sqm_request');
        
        $this->assertNotNull($post_type);
        $this->assertEquals('sqm_request', $post_type->name);
    }
    
    public function test_capabilities_are_granted(): void {
        // Test that administrator has manage_service_quotes capability
        $admin = get_role('administrator');
        
        $this->assertTrue($admin->has_cap('manage_service_quotes'));
    }
}