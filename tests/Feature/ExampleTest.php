<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_the_application_root_redirects_to_overview(): void
    {
        $this->withoutVite()
            ->get('/')
            ->assertRedirect('/overview');
    }
}
