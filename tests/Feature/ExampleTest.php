<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_public_entry_redirects_to_login(): void
    {
        $this->get('/')->assertRedirect(route('login'));
        $this->get('/login')->assertOk()->assertSee('Masuk ke ruang kerja');
        $this->get('/register')->assertOk()->assertDontSee('name="role"', false);
    }
}
