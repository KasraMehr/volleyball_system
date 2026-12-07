<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     */
    public function test_root_shows_public_landing(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page->component('Landing'));
    }

    public function test_production_login_does_not_expose_demo_credentials(): void
    {
        config()->set('app.env', 'production');

        $this->get('/login?role=coach')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Auth/Login')
                ->where('selectedRole', 'coach')
                ->where('demoAccount', null));
    }
}
