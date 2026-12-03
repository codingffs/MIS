<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_the_application_redirects_to_admin_and_login_loads(): void
    {
        $this->get('/')->assertRedirect('/admin');
        $this->get('/admin/login')->assertStatus(200);
        $this->get('/admin/password-reset/request')->assertStatus(200);
    }
}
