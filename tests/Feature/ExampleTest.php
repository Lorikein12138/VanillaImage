<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    use \Illuminate\Foundation\Testing\RefreshDatabase;

    /**
     * A basic test example.
     *
     * @return void
     */
    public function test_the_application_returns_a_successful_response()
    {
        $response = $this->get('/');

        $response->assertStatus(302);
    }

    public function test_guest_verification_request_redirects_to_login(): void
    {
        $this->get('/verify-email/17/example-hash?signature=synthetic&expires=1')
            ->assertRedirect(route('login'));
    }
}
