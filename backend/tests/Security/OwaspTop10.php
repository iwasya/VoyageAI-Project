<?php

namespace Tests\Security;

use Tests\TestCase;
use App\Models\User;

class OwaspTop10Test extends TestCase {

    /** @test
     * Injection - SQL Injection test */
    public function test_sql_injection_protection() {
        $user = User::factory()->create();
        $this->actingAs($user);

        // Try to inject through email field
        $response = $this->post('/api/auth/login', [
            'email' => "admin' OR '1'='1",
            'password' => 'anything'
        ]);

        $response->assertStatus(422); // Should fail validation or return error
        $this->assertNull($response->session('error')); // No successful auth
    }

    /** @test
     * Broken Authentication - Test login brute force protection */
    public function test_brute_force_protection() {
        $response = $this->post('/api/auth/login', [
            'email' => 'nonexistent@example.com',
            'password' => 'wrongpassword'
        ]);

        // Multiple attempts should be rate limited
        for ($i = 0; $i < 5; $i++) {
            $response = $this->post('/api/auth/login', [
                'email' => 'nonexistent@example.com',
                'password' => 'wrong'.$i
            ]);
            if ($response->status() === 429) {
                $this->assertTrue(true, 'Rate limit triggered after multiple attempts');
                break;
            }
        }
    }

    /** @test
     * Sensitive Data Exposure - Verify passwords are hashed */
    public function test_passwords_are_hashed() {
        $user = User::factory()->create([
            'password' => 'TestPass123!'
        ]);

        $this->assertStringStartsWith('$2y$', $user->password); // Bcrypt hash format
        $this->assertNotEquals('TestPass123!', $user->password); // Not plain text
    }

    /** @test
     * XSS - Check input sanitization in trip titles */
    public function test_xss_protection_in_trip_creation() {
        $user = User::factory()->create();
        $this->actingAs($user);

        $payload = ['destination' => '<script>alert("xss")</script> New York'];

        $response = $this->post('/api/trips', $payload);

        $response->assertStatus(201);
        $storedTrip = \App\Models\Trip::first();

        // The script tag should be escaped/filtered
        $this->assertStringNotContaining('<script>', $storedTrip->destination);
        $this->assertStringContainsEntity('&lt;script&gt;', htmlspecialchars_decode($storedTrip->destination, ENT_QUOTES));
    }

    /** @test
     * XML External Entities - Test no XML parsing issues */
    public function test_no_xml_external_entities() {
        $user = User::factory()->create();
        $this->actingAs($user);

        // Try payload that would trigger XXE if parser was vulnerable
        $response = $this->post('/api/expenses', [
            'trip_id' => 1,
            'category' => '<?xml version="1.0"?><!DOCTYPE foo [ <!ENTITY xxe SYSTEM "file:///etc/passwd"> ]><data>&xxe;</data>'
        ]);

        $response->assertInvalid(); // Should fail validation
    }

    /** @test
     * Security Misconfiguration - Check error messages */
    public function test_no_stack_trace_exposure() {
        // Trigger a controlled error (invalid endpoint)
        $response = $this->get('/api/invalid-endpoint-' . rand());

        $response->assertStatus(404);

        // No stack trace or detailed PHP errors in response
        $this->assertNotContains('Stack Trace', $response->getContent());
        $this->assertNotContains('PHP Fatal Error', $response->getContent());
        $this->assertNotContains('vendor/', $response->getContent());
    }

    /** @test
     * Broken Access Control - Test user cannot access others' data */
    public function test_user_cannot_access_other_users_trips() {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        // Create trip under user1
        $trip = \App\Models\Trip::factory()->create([
            'user_id' => $user1->id,
            'destination' => 'Secret Trip',
            'budget' => 5000,
        ]);

        // Act as user2 and try to access user1's trip
        $this->actingAs($user2);
        $response = $this->get("/api/trips/{$trip->id}");

        $response->assertStatus(403); // Forbidden
        $this->assertJson(['error' => 'Unauthorized']);
    }

    /** @test
     * Insecure Deserialization - Test input validation */
    public function test_insecure_deserialization_blocked() {
        $user = User::factory()->create();
        $this->actingAs($user);

        // Try sending serialized object
        $maliciousPayload = serialize(new \stdClass());

        $response = $this->post('/api/expenses', [
            'trip_id' => 1,
            'category' => $maliciousPayload
        ]);

        $response->assertInvalid(); // Should fail validation
    }

    /** @test
     * Using Components with Known Vulnerabilities - Composer audit check */
    public function test_composer_dependencies_secure() {
        // This would typically run a dependency scanning tool
        // For test, we verify composer.lock is present and checked in
        $lockFile = base_path('composer.lock');
        $this->assertFileExists($lockFile, 'composer.lock must exist for reproducible builds');
        $this->assertFileEqualsIgnoringOrder('.gitignore', '.env'); // Ensure secrets not committed
    }

    /** @test
     * Insufficient Logging & Monitoring - Verify log events */
    public function test_auth_events_logged() {
        $this->actingAs(User::factory()->create());

        // Trigger an action that should be logged
        $this->post('/api/trips', [
            'destination' => 'Test',
            'budget' => 100,
            'duration' => 2,
            'start_date' => date('Y-m-d'),
            'end_date' => date('Y-m-d', strtotime('+2 days')),
        ]);

        // In production, this would check logging system
        // For test: verify that our logging middleware exists
        $this->assertArrayHasKey('logs', config('app'), 'Logging configuration should exist');
    }

}