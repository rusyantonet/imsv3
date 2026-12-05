<?php

namespace Tests\Feature\Settings;

use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileUpdateTest extends TestCase
{
    use RefreshDatabase;

    private function createUserWithProject(): array
    {
        $user = User::factory()->create();

        $project = Project::create([
            'name' => 'Test Project',
            'active' => true,
        ]);

        $user->projects()->attach($project->id);

        return [$user, $project];
    }

    public function test_profile_page_is_displayed()
    {
        [$user, $project] = $this->createUserWithProject();

        $response = $this
            ->actingAs($user)
            ->withSession(['current_project_id' => $project->id])
            ->get('/settings/profile');

        $response->assertOk();
    }

    public function test_profile_information_can_be_updated()
    {
        [$user, $project] = $this->createUserWithProject();

        $originalEmail = $user->email;
        $originalUsername = $user->username;

        $response = $this
            ->actingAs($user)
            ->withSession(['current_project_id' => $project->id])
            ->patch('/settings/profile', [
                'name' => 'Test User',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('profile.edit', absolute: false));

        $user->refresh();

        $this->assertSame('Test User', $user->name);
        $this->assertSame($originalEmail, $user->email);
        $this->assertSame($originalUsername, $user->username);
    }

    public function test_profile_update_does_not_allow_email_changes()
    {
        [$user, $project] = $this->createUserWithProject();

        $originalEmail = $user->email;

        $response = $this
            ->actingAs($user)
            ->withSession(['current_project_id' => $project->id])
            ->patch('/settings/profile', [
                'name' => 'Test User',
                'email' => 'changed@example.com',
            ]);

        $response
            ->assertSessionHasNoErrors();

        $this->assertSame($originalEmail, $user->refresh()->email);
    }

    public function test_users_cannot_delete_their_own_account()
    {
        [$user, $project] = $this->createUserWithProject();

        $response = $this
            ->actingAs($user)
            ->withSession(['current_project_id' => $project->id])
            ->delete('/settings/profile', [
                'password' => 'password',
            ]);

        $response->assertStatus(405);

        $this->assertNotNull($user->fresh());
    }
}