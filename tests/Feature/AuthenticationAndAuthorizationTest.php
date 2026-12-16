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

    public function test_user_password_accepts_six_character_simple_password_and_returns_indonesian_errors(): void
    {
        $admin = $this->createUser('admin');

        // Rejects < 6 characters with Indonesian message (never raw validation.* key)
        Livewire::actingAs($admin)
            ->test(UserForm::class)
            ->set('name', 'Teknisi Baru')
            ->set('email', 'teknisi-pendek@example.test')
            ->set('role', 'teknisi')
            ->set('password', '12345')
            ->set('passwordConfirmation', '12345')
            ->call('save')
            ->assertHasErrors(['password'])
            ->assertSee('Kata sandi minimal 6 karakter.')
            ->assertDontSee('validation.password.');

        // Accepts simple 6+ char password without mixed case (e.g. admin123 / 123456)
        Livewire::actingAs($admin)
            ->test(UserForm::class)
            ->set('name', 'Teknisi Baru')
            ->set('email', 'teknisi-baru@example.test')
            ->set('role', 'teknisi')
            ->set('password', '123456')
            ->set('passwordConfirmation', '123456')
            ->call('save')
            ->assertHasNoErrors();

        $created = User::query()->where('email', 'teknisi-baru@example.test')->firstOrFail();
        $this->assertTrue(Hash::check('123456', $created->password));

        // Edit catches confirmation filled while password left blank
        Livewire::actingAs($admin)
            ->test(UserForm::class, ['user' => $created])
            ->set('password', '')
            ->set('passwordConfirmation', 'abcdef')
            ->call('save')
            ->assertHasErrors(['password'])
            ->assertSee('Kata sandi wajib diisi.');

        // Edit updates password cleanly with lowercase+digits
        Livewire::actingAs($admin)
            ->test(UserForm::class, ['user' => $created])
            ->set('password', 'admin123')
            ->set('passwordConfirmation', 'admin123')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertTrue(Hash::check('admin123', $created->fresh()->password));

        // ResetPassword accepts 6-char simple password too
        Livewire::actingAs($admin)
            ->test(ResetPassword::class, ['user' => $created])
            ->set('password', '654321')
            ->set('passwordConfirmation', '654321')
            ->call('resetPassword')
            ->assertHasNoErrors();

        $this->assertTrue(Hash::check('654321', $created->fresh()->password));
    }

    public function test_user_can_login_using_username_or_phone_number(): void
    {
        $user = $this->createUser('operator');
        $user->update([
            'username' => 'noc_pusaka',
            'phone' => User::normalizePhone('+62 812-3456-7890'),
        ]);

        // Login with username
        $this->from('/login')->post('/login', [
            'email' => 'noc_pusaka',
            'password' => 'StrongPass123!',
        ])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);

        $this->post('/logout');

        // Login with 08... format matching normalized +62 number
        $this->from('/login')->post('/login', [
            'email' => '081234567890',
            'password' => 'StrongPass123!',
        ])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);

        $this->post('/logout');

        // Login with formatted +62 812-3456-7890
        $this->from('/login')->post('/login', [
            'email' => '+62 812-3456-7890',
            'password' => 'StrongPass123!',
        ])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);

        // Inactive user cannot login using username or phone
        $this->post('/logout');
        $user->update(['is_active' => false]);
        $this->from('/login')->post('/login', [
            'email' => 'noc_pusaka',
            'password' => 'StrongPass123!',
        ])->assertRedirect('/login')->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_admin_can_use_role_template_and_customize_per_user_credentials(): void
    {
        $admin = $this->createUser('admin');

        // 1. Create NOC (Operator) with custom credentials: grant import-export, revoke manage-network
        Livewire::actingAs($admin)
            ->test(UserForm::class)
            ->assertSee('NOC (Operator)')
            ->set('name', 'Operator Custom')
            ->set('email', 'noc-custom@example.test')
            ->set('username', 'Noc.Custom')
            ->set('phone', '+62811-2233-4455')
            ->set('role', 'operator')
            ->assertSet('selectedPermissions', fn (array $perms): bool => in_array('manage-network', $perms, true) && in_array('manage-customers', $perms, true))
            ->set('useCustomPermissions', true)
            ->set('selectedPermissions', ['view-dashboard', 'view-network', 'manage-customers', 'import-export'])
            ->set('password', 'admin123')
            ->set('passwordConfirmation', 'admin123')
            ->call('save')
            ->assertHasNoErrors();

        $customUser = User::query()->where('email', 'noc-custom@example.test')->firstOrFail();
        $this->assertSame('noc.custom', $customUser->username);
        $this->assertSame('081122334455', $customUser->phone);
        $this->assertTrue($customUser->use_custom_permissions);
        $this->assertTrue($customUser->hasRole('operator'));

        // Custom user HAS import-export (beyond operator template) and manage-customers
        $this->assertTrue($customUser->hasPermissionTo('import-export'));
        $this->assertTrue($customUser->hasPermissionTo('manage-customers'));
        // Custom user DOES NOT have manage-network (revoked from operator template)
        $this->assertFalse($customUser->hasPermissionTo('manage-network'));

        $this->actingAs($customUser)->get(route('import-export.index'))->assertOk();
        $this->actingAs($customUser)->get(route('customers.create'))->assertOk();
        $this->actingAs($customUser)->get(route('olts.create'))->assertForbidden();

        // 2. Switching back to Role Template restores operator defaults (manage-network enabled, import-export disabled)
        Livewire::actingAs($admin)
            ->test(UserForm::class, ['user' => $customUser])
            ->set('useCustomPermissions', false)
            ->call('save')
            ->assertHasNoErrors();

        $customUser->refresh();
        $this->assertFalse($customUser->use_custom_permissions);
        $this->assertTrue($customUser->hasPermissionTo('manage-network'));
        $this->assertFalse($customUser->hasPermissionTo('import-export'));

        // 3. Anti-lockout: admin cannot strip manage-users from themselves
        Livewire::actingAs($admin)
            ->test(UserForm::class, ['user' => $admin])
            ->set('useCustomPermissions', true)
            ->set('selectedPermissions', ['view-dashboard'])
            ->call('save')
            ->assertHasErrors('permissions');
    }

    public function test_user_can_update_username_and_phone_from_profile(): void
    {
        $user = $this->createUser('teknisi');

        Livewire::actingAs($user)
            ->test(Profile::class)
            ->set('username', 'teknisi_lapangan')
            ->set('phone', '0855-6677-8899')
            ->call('saveProfile')
            ->assertHasNoErrors();

        $this->assertSame('teknisi_lapangan', $user->fresh()->username);
        $this->assertSame('085566778899', $user->fresh()->phone);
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
