<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_login_redirect_from_home(): void
    {
        $this->get('/')->assertRedirect('/login');
    }
}
