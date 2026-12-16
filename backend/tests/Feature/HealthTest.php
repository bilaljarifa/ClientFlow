<?php

namespace Tests\Feature;

use Tests\TestCase;

class HealthTest extends TestCase
{
    public function test_the_api_server_reports_its_health(): void
    {
        $this->get('/up')->assertOk();
    }
}
