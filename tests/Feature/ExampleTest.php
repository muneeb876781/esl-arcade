<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_arcade_home_loads(): void
    {
        $this->get('/')->assertOk()->assertSee('All games');
    }

    public function test_unknown_game_page_is_404(): void
    {
        $this->get('/game/no-such-game')->assertNotFound();
    }

    public function test_unsigned_game_link_is_blocked(): void
    {
        $this->get('/play/no-such-game')->assertForbidden();
    }

    public function test_admin_needs_login(): void
    {
        $this->get('/admin/dashboard')->assertRedirect('/admin/login');
    }

    public function test_api_needs_key(): void
    {
        $this->getJson('/api/games')
            ->assertStatus(401)
            ->assertJson(['success' => false]);
    }

    public function test_api_docs_page_loads(): void
    {
        $this->get('/docs')->assertOk()->assertSee('Game Hub API');
    }

    public function test_api_errors_are_json_without_accept_header(): void
    {
        $this->get('/api/games')->assertStatus(401)->assertJson(['success' => false]);
    }
}
