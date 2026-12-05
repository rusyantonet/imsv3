<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_page()
    {
        $response = $this->get('/dashboard');

        $response->assertRedirect('/login');
    }

    public function test_authenticated_users_can_visit_the_dashboard()
    {
        $user = User::factory()->create();

        $project = Project::create([
            'name' => 'Test Project',
            'active' => true,
        ]);

        $user->projects()->attach($project->id);

        $response = $this
            ->actingAs($user)
            ->withSession(['current_project_id' => $project->id])
            ->get('/dashboard');

        $response->assertOk();
    }
}