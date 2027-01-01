<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_sent_to_the_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_the_login_page_loads_and_there_is_no_sign_up(): void
    {
        $this->get('/admin/login')->assertOk();
        $this->get('/admin/register')->assertNotFound();
    }

    public function test_the_owner_can_open_the_panel(): void
    {
        $owner = User::factory()->create();

        $this->actingAs($owner)->get('/admin')->assertOk();
    }

    public function test_a_second_user_cannot_open_the_panel(): void
    {
        User::factory()->create();
        $other = User::factory()->create();

        $this->actingAs($other)->get('/admin')->assertForbidden();
    }
}
