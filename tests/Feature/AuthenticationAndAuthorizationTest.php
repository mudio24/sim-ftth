<?php

namespace Tests\Feature;

use App\Livewire\Profile;
use App\Livewire\Users\ResetPassword;
use App\Livewire\Users\UserForm;
use App\Models\ActivityLog;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class AuthenticationAndAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->withoutVite();
    }

    public function test_user_can_login_and_session_is_authenticated(): void
    {
        $user = $this->createUser('admin');

        $this->from('/login')->post('/login', [
            'email' => $user->email,
            'password' => 'StrongPass123!',
        ])
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $user->id,
            'action' => 'auth.login',
        ]);
    }

    public function test_invalid_credentials_do_not_authenticate_user(): void
    {
        $user = $this->createUser('admin');

        $this->from('/login')->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_login_attempts_are_rate_limited(): void
    {
        $user = $this->createUser('admin');

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->from('/login')->post('/login', [
                'email' => $user->email,
                'password' => 'wrong-password',
            ])->assertRedirect('/login');
        }

        $this->from('/login')->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ])->assertRedirect('/login');

        $this->get('/login')->assertSee('Terlalu banyak percobaan masuk.');
    }

    public function test_logout_invalidates_authentication(): void
    {
        $user = $this->createUser('admin');

        $this->actingAs($user)
            ->post('/logout')
            ->assertRedirect(route('login'));

        $this->assertGuest();
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $user->id,
            'action' => 'auth.logout',
        ]);
    }

    public function test_guest_cannot_access_internal_pages(): void
    {
        $this->get('/dashboard')->assertRedirect(route('login'));
        $this->get('/profile')->assertRedirect(route('login'));
        $this->get('/users')->assertRedirect(route('login'));
    }

    public function test_admin_can_access_user_management(): void
    {
        $admin = $this->createUser('admin');

        $this->actingAs($admin)
            ->get('/users')
            ->assertOk()
            ->assertSee('Manajemen pengguna');
    }

    public function test_admin_can_open_user_details_edit_and_password_reset_pages(): void
    {
        $admin = $this->createUser('admin');
        $operator = $this->createUser('operator');
        $this->actingAs($admin);

        $this->get(route('users.show', $operator))->assertOk()->assertSee('Detail pengguna');
        $this->get(route('users.edit', $operator))->assertOk()->assertSee('Edit pengguna');
        $this->get(route('users.reset-password', $operator))->assertOk()->assertSee('Reset kata sandi');
    }

    public function test_operator_cannot_access_user_management(): void
    {
        $operator = $this->createUser('operator');

        $this->actingAs($operator)
            ->get('/users')
            ->assertForbidden();
    }

    public function test_only_authorized_admin_can_view_activity_logs(): void
    {
        $admin = $this->createUser('admin');
        ActivityLog::create([
            'user_id' => $admin->id,
            'action' => 'profile.updated',
            'subject_type' => User::class,
            'subject_id' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->get(route('activity-logs.index'))
            ->assertOk()
            ->assertSee('profile.updated');

        $operator = $this->createUser('operator');
        $this->actingAs($operator)
            ->get(route('activity-logs.index'))
            ->assertForbidden();
    }

    public function test_technician_cannot_manage_customers(): void
    {
        $technician = $this->createUser('teknisi');

        $this->assertFalse(Gate::forUser($technician)->allows('manage-customers'));
        $this->assertTrue(Gate::forUser($technician)->allows('view-network'));
    }

    public function test_inactive_user_cannot_login(): void
    {
        $user = $this->createUser('operator', false);

        $this->from('/login')->post('/login', [
            'email' => $user->email,
            'password' => 'StrongPass123!',
        ])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_last_active_admin_cannot_be_deactivated(): void
    {
        $admin = $this->createUser('admin');

        Livewire::actingAs($admin)
            ->test(UserForm::class, ['user' => $admin])
            ->set('isActive', false)
            ->call('save')
            ->assertHasErrors('is_active');

        $this->assertTrue($admin->fresh()->is_active);
    }

    public function test_last_active_admin_cannot_lose_the_admin_role(): void
    {
        $lastAdmin = $this->createUser('admin');
        $manager = $this->createUser('operator');
        $manager->givePermissionTo('manage-users');

        Livewire::actingAs($manager)
            ->test(UserForm::class, ['user' => $lastAdmin])
            ->set('role', 'operator')
            ->call('save')
            ->assertHasErrors('role');

        $this->assertTrue($lastAdmin->fresh()->hasRole('admin'));
    }

    public function test_user_cannot_change_own_role(): void
    {
        $admin = $this->createUser('admin');

        Livewire::actingAs($admin)
            ->test(UserForm::class, ['user' => $admin])
            ->set('role', 'operator')
            ->call('save')
            ->assertHasErrors('role');

        $this->assertTrue($admin->fresh()->hasRole('admin'));
    }

    public function test_admin_can_create_a_user_with_a_hashed_password(): void
    {
        $admin = $this->createUser('admin');

        Livewire::actingAs($admin)
            ->test(UserForm::class)
            ->set('name', 'Operator Example')
            ->set('email', 'operator@example.test')
            ->set('role', 'operator')
            ->set('password', 'StrongPass123!')
            ->set('passwordConfirmation', 'StrongPass123!')
            ->call('save')
            ->assertRedirect(route('users.show', User::query()->where('email', 'operator@example.test')->first()));

        $created = User::query()->where('email', 'operator@example.test')->firstOrFail();
        $this->assertTrue(Hash::check('StrongPass123!', $created->password));
        $this->assertTrue($created->hasRole('operator'));
    }

    public function test_admin_can_reset_another_users_password(): void
    {
        $admin = $this->createUser('admin');
        $target = $this->createUser('operator');

        Livewire::actingAs($admin)
            ->test(ResetPassword::class, ['user' => $target])
            ->set('password', 'UpdatedPass456!')
            ->set('passwordConfirmation', 'UpdatedPass456!')
            ->call('resetPassword')
            ->assertRedirect(route('users.show', $target));

        $this->assertTrue(Hash::check('UpdatedPass456!', $target->fresh()->password));
    }

    public function test_user_can_update_their_own_profile(): void
    {
        $user = $this->createUser('teknisi');

        Livewire::actingAs($user)
            ->test(Profile::class)
            ->set('name', 'Nama Baru')
            ->set('email', 'nama-baru@example.test')
            ->call('saveProfile')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Nama Baru',
            'email' => 'nama-baru@example.test',
        ]);
    }

    public function test_user_can_change_their_password_from_their_profile(): void
    {
        $user = $this->createUser('teknisi');

        Livewire::actingAs($user)
            ->test(Profile::class)
            ->set('currentPassword', 'StrongPass123!')
            ->set('newPassword', 'AnotherPass456!')
            ->set('newPasswordConfirmation', 'AnotherPass456!')
            ->call('changePassword')
            ->assertHasNoErrors();

        $this->assertTrue(Hash::check('AnotherPass456!', $user->fresh()->password));
    }

    private function createUser(string $role, bool $isActive = true): User
    {
        $user = User::factory()->create([
            'password' => Hash::make('StrongPass123!'),
            'is_active' => $isActive,
        ]);
        $user->assignRole($role);

        return $user;
    }
}
