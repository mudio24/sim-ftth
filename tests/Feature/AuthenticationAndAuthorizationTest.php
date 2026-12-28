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
        $this->assertFalse($technician->hasPermissionTo('customers.create'));
        $this->assertTrue(Gate::forUser($technician)->allows('view-network'));
        $this->assertTrue($technician->hasPermissionTo('areas.view'));
        $this->assertFalse($technician->hasPermissionTo('areas.edit'));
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

        // Non-admin with manage-users cannot edit an admin account at all
        $this->actingAs($manager)
            ->get(route('users.edit', $lastAdmin))
            ->assertForbidden();

        // The last active admin also cannot demote themselves from the admin role
        Livewire::actingAs($lastAdmin)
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

        // 1. Create NOC (Operator) with custom granular credentials: grant Excel import/export, revoke OLT create/edit/delete
        Livewire::actingAs($admin)
            ->test(UserForm::class)
            ->assertSee('NOC (Operator)')
            ->set('name', 'Operator Custom')
            ->set('email', 'noc-custom@example.test')
            ->set('username', 'Noc.Custom')
            ->set('phone', '+62811-2233-4455')
            ->set('role', 'operator')
            ->assertSet('selectedPermissions', fn (array $perms): bool => in_array('olts.create', $perms, true) && in_array('customers.create', $perms, true))
            ->set('useCustomPermissions', true)
            ->set('selectedPermissions', ['view-dashboard', 'areas.view', 'olts.view', 'customers.view', 'customers.create', 'import-data', 'export-data'])
            ->set('password', 'admin123')
            ->set('passwordConfirmation', 'admin123')
            ->call('save')
            ->assertHasNoErrors();

        $customUser = User::query()->where('email', 'noc-custom@example.test')->firstOrFail();
        $this->assertSame('noc.custom', $customUser->username);
        $this->assertSame('081122334455', $customUser->phone);
        $this->assertTrue($customUser->use_custom_permissions);
        $this->assertTrue($customUser->hasRole('operator'));

        // Custom user HAS import-data, export-data, and customers.create
        $this->assertTrue($customUser->hasPermissionTo('import-data'));
        $this->assertTrue($customUser->hasPermissionTo('export-data'));
        $this->assertTrue($customUser->hasPermissionTo('customers.create'));
        // Custom user DOES NOT have olts.create (revoked from operator template)
        $this->assertFalse($customUser->hasPermissionTo('olts.create'));

        $this->actingAs($customUser)->get(route('import-export.index'))->assertOk();
        $this->actingAs($customUser)->get(route('customers.create'))->assertOk();
        $this->actingAs($customUser)->get(route('olts.create'))->assertForbidden();

        // 2. Switching back to Role Template restores operator defaults (olts.create enabled, import-data/export-data disabled)
        Livewire::actingAs($admin)
            ->test(UserForm::class, ['user' => $customUser])
            ->set('useCustomPermissions', false)
            ->call('save')
            ->assertHasNoErrors();

        $customUser->refresh();
        $this->assertFalse($customUser->use_custom_permissions);
        $this->assertTrue($customUser->hasPermissionTo('olts.create'));
        $this->assertFalse($customUser->hasPermissionTo('import-data'));
        $this->assertFalse($customUser->hasPermissionTo('export-data'));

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

    public function test_manage_users_without_manage_roles_cannot_change_roles_or_touch_admin(): void
    {
        $admin = $this->createUser('admin');
        $operator = $this->createUser('operator');
        $hrUser = $this->createUser('operator');
        $hrUser->use_custom_permissions = true;
        $hrUser->save();
        $hrUser->syncPermissions(['view-dashboard', 'manage-users']);

        // Cannot edit or reset password of an admin account
        $this->actingAs($hrUser)->get(route('users.edit', $admin))->assertForbidden();
        $this->actingAs($hrUser)->get(route('users.reset-password', $admin))->assertForbidden();

        // Can update identity of non-admin user without changing role/permissions
        Livewire::actingAs($hrUser)
            ->test(UserForm::class, ['user' => $operator])
            ->set('name', 'Operator Updated')
            ->call('save')
            ->assertHasNoErrors();
        $this->assertSame('Operator Updated', $operator->fresh()->name);

        // Cannot change role or switch custom permissions mode
        Livewire::actingAs($hrUser)
            ->test(UserForm::class, ['user' => $operator])
            ->set('role', 'admin')
            ->call('save')
            ->assertHasErrors('role');

        Livewire::actingAs($hrUser)
            ->test(UserForm::class, ['user' => $operator])
            ->set('useCustomPermissions', true)
            ->call('save')
            ->assertHasErrors('role');
    }

    public function test_non_admin_with_manage_roles_cannot_promote_to_admin_or_grant_sql_backup(): void
    {
        $admin = $this->createUser('admin');
        $teknisi = $this->createUser('teknisi');
        $manager = $this->createUser('operator');
        $manager->use_custom_permissions = true;
        $manager->save();
        $manager->syncPermissions(['view-dashboard', 'manage-users', 'manage-roles']);

        $this->actingAs($manager)->get(route('users.edit', $admin))->assertForbidden();
        $this->actingAs($manager)->get(route('users.reset-password', $admin))->assertForbidden();

        Livewire::actingAs($manager)
            ->test(UserForm::class, ['user' => $teknisi])
            ->set('role', 'admin')
            ->call('save')
            ->assertHasErrors('role');

        Livewire::actingAs($manager)
            ->test(UserForm::class, ['user' => $teknisi])
            ->set('useCustomPermissions', true)
            ->set('selectedPermissions', ['view-dashboard', 'import-data', 'export-data', 'manage-sql-backup'])
            ->call('save')
            ->assertHasErrors('permissions');
    }

    public function test_manage_sql_backup_respects_custom_permissions(): void
    {
        $admin = $this->createUser('admin');
        $this->assertTrue(Gate::forUser($admin)->allows('manage-sql-backup'));

        $admin->use_custom_permissions = true;
        $admin->save();
        $admin->syncPermissions(['view-dashboard', 'import-data', 'export-data', 'manage-users', 'manage-roles']);
        $this->assertFalse(Gate::forUser($admin->fresh())->allows('manage-sql-backup'));
        $this->actingAs($admin->fresh())->get(route('import-export.sql.import'))->assertForbidden();
    }

    public function test_user_form_helpers_users_index_filters_and_profile_access_summary(): void
    {
        $admin = $this->createUser('admin');
        $customTech = $this->createUser('teknisi', false);
        $customTech->use_custom_permissions = true;
        $customTech->save();
        $customTech->syncPermissions(['view-dashboard', 'areas.view']);

        // Dependency helper, full-access module toggle, and group toggle
        Livewire::actingAs($admin)
            ->test(UserForm::class)
            ->set('useCustomPermissions', true)
            ->set('selectedPermissions', ['areas.edit'])
            ->call('addMissingDependencies')
            ->assertSet('selectedPermissions', fn (array $perms): bool => in_array('areas.view', $perms, true))
            ->call('toggleModuleFullAccess', 'areas', true)
            ->assertSet('selectedPermissions', fn (array $perms): bool => in_array('areas.view', $perms, true) && in_array('areas.create', $perms, true) && in_array('areas.edit', $perms, true) && in_array('areas.delete', $perms, true))
            ->call('toggleModuleFullAccess', 'areas', false)
            ->assertSet('selectedPermissions', fn (array $perms): bool => ! in_array('areas.create', $perms, true) && ! in_array('areas.delete', $perms, true))
            ->call('togglePermissionGroup', 'Pelanggan & Lapangan', true)
            ->assertSet('selectedPermissions', fn (array $perms): bool => in_array('manage-odp-notes', $perms, true) && in_array('manage-odp-photos', $perms, true) && in_array('customers.connection', $perms, true));

        // Users index filters & status toggle
        Livewire::actingAs($admin)
            ->test(\App\Livewire\Users\Index::class)
            ->set('roleFilter', 'teknisi')
            ->set('statusFilter', 'inactive')
            ->set('modeFilter', 'custom')
            ->assertSee($customTech->name)
            ->assertDontSee($admin->name)
            ->call('toggleStatus', $customTech->id);
        $this->assertTrue($customTech->fresh()->is_active);

        // Profile shows read-only access summary
        $this->actingAs($customTech->fresh())
            ->get(route('profile'))
            ->assertOk()
            ->assertSee('Hak Akses Akun Anda')
            ->assertSee('2 izin aktif');
    }

    public function test_granular_module_permissions_enforce_buttons_and_routes(): void
    {
        $area = \App\Models\Area::factory()->create(['name' => 'Wilayah Granular']);

        $editor = $this->createUser('operator');
        $editor->use_custom_permissions = true;
        $editor->save();
        $editor->syncPermissions(['areas.view', 'areas.edit']);

        // Index shows Edit but hides Tambah & Hapus
        $this->actingAs($editor)
            ->get(route('areas.index'))
            ->assertOk()
            ->assertSee('Edit')
            ->assertDontSee('+ Tambah wilayah')
            ->assertDontSee('wire:click="confirmDelete('.$area->id.')"', false);

        // Show allows edit link, blocks delete button
        $this->actingAs($editor)
            ->get(route('areas.show', $area))
            ->assertOk()
            ->assertSee(route('areas.edit', $area), false)
            ->assertDontSee('wire:click="confirmDelete"', false);

        $this->actingAs($editor)->get(route('areas.edit', $area))->assertOk();
        $this->actingAs($editor)->get(route('areas.create'))->assertForbidden();

        // Export-only user sees Export section, hides Import wizard/template, blocked on import routes
        $exporter = $this->createUser('operator');
        $exporter->use_custom_permissions = true;
        $exporter->save();
        $exporter->syncPermissions(['export-data']);

        $this->actingAs($exporter)
            ->get(route('import-export.index'))
            ->assertOk()
            ->assertSee('Export Data SIM FTTH (.xlsx)')
            ->assertDontSee('Buka Wizard Import Excel')
            ->assertDontSee('Download Template Excel (.xlsx)');

        $this->actingAs($exporter)->get(route('import-export.import'))->assertForbidden();
        $this->actingAs($exporter)->get(route('import-export.template', 'areas'))->assertForbidden();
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
