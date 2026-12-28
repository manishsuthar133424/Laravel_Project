<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login_from_protected_routes(): void
    {
        $this->get(route('results.index'))->assertRedirect(route('login'));
        $this->get(route('results.create'))->assertRedirect(route('login'));
        $this->get(route('results.report-card'))->assertRedirect(route('login'));
        $this->get(route('results.export'))->assertRedirect(route('login'));
        $this->get(route('teachers.index'))->assertRedirect(route('login'));
    }

    public function test_public_registration_route_is_disabled(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register', [
            'name' => 'Stranger',
            'email' => 'stranger@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertNotFound();
    }

    public function test_active_staff_can_login_with_valid_credentials(): void
    {
        $user = User::factory()->create([
            'name' => 'School Teacher',
            'email' => 'teacher@school.test',
            'password' => 'secret123',
            'is_active' => true,
        ]);

        $response = $this->post(route('login.attempt'), [
            'email' => 'teacher@school.test',
            'password' => 'secret123',
        ]);

        $response->assertRedirect(route('results.index'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_inactive_staff_cannot_login(): void
    {
        User::factory()->inactive()->create([
            'email' => 'former@school.test',
            'password' => 'secret123',
        ]);

        $response = $this->from(route('login'))->post(route('login.attempt'), [
            'email' => 'former@school.test',
            'password' => 'secret123',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_admin_can_create_edit_and_deactivate_teacher_accounts(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('teachers.index'))->assertOk()->assertSee('Manage Staff Accounts');

        $this->actingAs($admin)->post(route('teachers.store'), [
            'name' => 'Rajesh Kumar',
            'email' => 'rajesh@school.test',
            'role' => User::ROLE_TEACHER,
            'password' => 'teacher123',
            'password_confirmation' => 'teacher123',
        ])->assertRedirect(route('teachers.index'));

        $teacher = User::where('email', 'rajesh@school.test')->firstOrFail();
        $this->assertTrue($teacher->is_active);
        $this->assertSame(User::ROLE_TEACHER, $teacher->role);

        $this->actingAs($admin)->patch(route('teachers.toggle-status', $teacher))
            ->assertRedirect(route('teachers.index'));

        $this->assertFalse($teacher->fresh()->is_active);
    }

    public function test_teacher_cannot_access_admin_staff_management_or_delete_results(): void
    {
        $teacher = User::factory()->create(['role' => User::ROLE_TEACHER]);

        $this->actingAs($teacher)->get(route('teachers.index'))->assertForbidden();
        $this->actingAs($teacher)->delete(route('results.destroy', 'non-existent-id'))->assertForbidden();
    }

    public function test_signed_in_user_can_change_their_own_password(): void
    {
        $user = User::factory()->create(['password' => 'oldpass123']);

        $response = $this->actingAs($user)->put(route('password.update'), [
            'current_password' => 'oldpass123',
            'password' => 'newpass123',
            'password_confirmation' => 'newpass123',
        ]);

        $response->assertRedirect(route('results.index'));
        $this->assertTrue(Hash::check('newpass123', $user->fresh()->password));
    }

    public function test_authenticated_user_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('logout'));

        $response->assertRedirect(route('login'));
        $this->assertGuest();
    }
}
