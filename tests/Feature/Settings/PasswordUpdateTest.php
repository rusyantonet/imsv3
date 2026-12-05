<?php

namespace Tests\Feature\Settings;

use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PasswordUpdateTest extends TestCase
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

    public function test_password_can_be_updated()
    {
        [$user, $project] = $this->createUserWithProject();

        $response = $this
            ->actingAs($user)
            ->withSession(['current_project_id' => $project->id])
            ->from('/settings/password')
            ->put('/settings/password', [
                'current_password' => 'password',
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/settings/password');

        $this->assertTrue(
            Hash::check('new-password', $user->refresh()->password)
        );
    }

    public function test_correct_password_must_be_provided_to_update_password()
    {
        [$user, $project] = $this->createUserWithProject();

        $response = $this
            ->actingAs($user)
            ->withSession(['current_project_id' => $project->id])
            ->from('/settings/password')
            ->put('/settings/password', [
                'current_password' => 'wrong-password',
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ]);

        $response
            ->assertSessionHasErrors('current_password')
            ->assertRedirect('/settings/password');
    }
}