<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * The Integration API reference is a public page on the site itself.
 */
class IntegrationApiDocsTest extends TestCase
{
    public function test_docs_page_is_public_and_shows_this_environments_base_url()
    {
        $this->get('/developers/integration-api')
            ->assertOk()
            ->assertSee('GoSample Integration API')
            ->assertSee(url('/api/integration/v1'))
            ->assertSee('X-GoSample-Signature');
    }
}
