<?php

namespace Tests\Feature\Staff;

use App\Enums\RoleName;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class StaffAccountsTest extends StaffTestCase
{
    public function test_admin_can_create_a_midwife_with_account_profile_cadre_and_primary_clinic(): void
    {
        $admin = $this->admin();
        $clinic = $this->clinic();

        $this->actingAs($admin)->post(route('staff.store'), [
            'first_name' => 'Mary',
            'last_name' => 'Lado',
            'email' => 'mary@example.com',
            'phone' => '0912345678',
            'role' => RoleName::Midwife->value,
            'cadre_id' => $this->cadre()->id,
            'facility_id' => $clinic->id,
            'temporary_password' => 'TempPass12!',
        ])->assertRedirect();

        $user = User::query()->where('email', 'mary@example.com')->firstOrFail();
        $this->assertTrue($user->hasRole(RoleName::Midwife->value));
        $this->assertSame('Mary Lado', $user->name);
        $this->assertSame('+211912345678', $user->phone);
        $this->assertNotNull($user->staffProfile);
        $this->assertTrue($user->activeAssignments()->where('is_primary', true)->where('facility_id', $clinic->id)->exists());
    }

    public function test_creating_a_midwife_without_primary_clinic_or_supervisor_without_assignment_fails(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('staff.store'), [
            'first_name' => 'Mary',
            'last_name' => 'Lado',
            'email' => 'mary2@example.com',
            'role' => RoleName::Midwife->value,
            'cadre_id' => $this->cadre()->id,
        ])->assertRedirect()->assertSessionHas('error');

        $this->actingAs($admin)->post(route('staff.store'), [
            'first_name' => 'Sara',
            'last_name' => 'Kenyi',
            'email' => 'sara@example.com',
            'role' => RoleName::Supervisor->value,
            'cadre_id' => $this->cadre('nurse')->id,
        ])->assertRedirect()->assertSessionHas('error');
    }

    public function test_duplicate_phone_or_email_fails(): void
    {
        $admin = $this->admin();
        $clinic = $this->clinic();
        User::factory()->create(['email' => 'dup@example.com', 'phone' => '+211911111111']);

        $this->actingAs($admin)->post(route('staff.store'), [
            'first_name' => 'A',
            'last_name' => 'B',
            'email' => 'dup@example.com',
            'role' => RoleName::Midwife->value,
            'cadre_id' => $this->cadre()->id,
            'facility_id' => $clinic->id,
        ])->assertSessionHas('error');

        $this->actingAs($admin)->post(route('staff.store'), [
            'first_name' => 'A',
            'last_name' => 'B',
            'email' => 'other@example.com',
            'phone' => '0911111111',
            'role' => RoleName::Midwife->value,
            'cadre_id' => $this->cadre()->id,
            'facility_id' => $clinic->id,
        ])->assertSessionHas('error');
    }

    public function test_user_with_must_change_password_is_forced_to_change_it(): void
    {
        $user = User::factory()->superAdmin()->create(['must_change_password' => true]);

        $this->actingAs($user)->get(route('dashboard'))->assertRedirect(route('password.change'));
        $this->actingAs($user)->get(route('staff.index'))->assertRedirect(route('password.change'));
    }

    public function test_supervisor_can_set_temporary_password_only_for_staff_in_scope(): void
    {
        $clinic = $this->clinic();
        $other = $this->clinic();
        $supervisor = $this->makeStaff(RoleName::Supervisor, [], $clinic);
        $inScope = $this->makeStaff(RoleName::Midwife, ['email' => null, 'phone' => '+211922222222'], $clinic);
        $outScope = $this->makeStaff(RoleName::Midwife, ['email' => null, 'phone' => '+211933333333'], $other);

        $this->actingAs($supervisor)->post(route('staff.reset-password', $outScope))->assertForbidden();

        $response = $this->actingAs($supervisor)->post(route('staff.reset-password', $inScope));
        $response->assertRedirect()->assertSessionHas('temporary_password');
        $plain = session('temporary_password');
        $this->assertNotSame($plain, $inScope->fresh()->password);
        $this->assertTrue(Hash::check($plain, $inScope->fresh()->password));
        $this->assertTrue($inScope->fresh()->must_change_password);
    }

    public function test_deactivating_ends_assignments_logs_out_and_blocks_login_reactivating_allows_login(): void
    {
        $admin = $this->admin();
        $clinic = $this->clinic();
        $staff = $this->makeStaff(RoleName::Midwife, ['email' => 'mid@example.com', 'password' => 'password'], $clinic);
        DB::table('sessions')->insert([
            'id' => 'sess1',
            'user_id' => $staff->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'test',
            'payload' => 'x',
            'last_activity' => time(),
        ]);

        $this->actingAs($admin)->post(route('staff.deactivate', $staff), ['reason' => 'Left'])->assertRedirect();
        $staff->refresh();
        $this->assertSame(UserStatus::Inactive, $staff->status);
        $this->assertSame(0, $staff->activeAssignments()->count());
        $this->assertSame(0, DB::table('sessions')->where('user_id', $staff->id)->count());

        $this->post(route('logout'));
        $this->post(route('login'), ['email' => 'mid@example.com', 'password' => 'password'])
            ->assertSessionHasErrors('email');

        $this->actingAs($admin)->post(route('staff.reactivate', $staff))->assertRedirect();
        $this->post(route('logout'));
        $this->post(route('login'), ['email' => 'mid@example.com', 'password' => 'password'])
            ->assertRedirect(route('dashboard'));
    }

    public function test_user_cannot_change_own_role_or_deactivate_themselves(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->put(route('staff.update', $admin), [
            'first_name' => 'Ad',
            'last_name' => 'Min',
            'email' => $admin->email,
            'role' => RoleName::Supervisor->value,
            'cadre_id' => $this->cadre('nurse')->id,
        ])->assertSessionHas('error');

        $this->actingAs($admin)->post(route('staff.deactivate', $admin), ['reason' => 'Nope'])->assertForbidden();
    }

    public function test_only_super_admin_can_give_the_super_admin_role(): void
    {
        $admin = $this->admin();
        $clinic = $this->clinic();

        $this->actingAs($admin)->post(route('staff.store'), [
            'first_name' => 'Root',
            'last_name' => 'User',
            'email' => 'root2@example.com',
            'role' => RoleName::SuperAdmin->value,
        ])->assertSessionHas('error');

        $super = $this->superAdmin();
        $this->actingAs($super)->post(route('staff.store'), [
            'first_name' => 'Root',
            'last_name' => 'User',
            'email' => 'root3@example.com',
            'role' => RoleName::SuperAdmin->value,
            'temporary_password' => 'TempPass12!',
        ])->assertRedirect();

        $this->assertTrue(User::query()->where('email', 'root3@example.com')->first()->hasRole(RoleName::SuperAdmin->value));
    }

    public function test_users_name_updates_when_profile_name_changes(): void
    {
        $admin = $this->admin();
        $staff = $this->makeStaff(RoleName::Midwife, [], $this->clinic());

        $this->actingAs($admin)->put(route('staff.update', $staff), [
            'first_name' => 'New',
            'last_name' => 'Name',
            'email' => $staff->email,
            'role' => RoleName::Midwife->value,
            'cadre_id' => $staff->staffProfile->cadre_id,
        ])->assertRedirect();

        $this->assertSame('New Name', $staff->fresh()->name);
    }

    public function test_staff_photo_is_only_served_to_logged_in_users_with_users_view(): void
    {
        $admin = $this->admin();
        $staff = $this->makeStaff(RoleName::Midwife, [], $this->clinic());
        $staff->staffProfile->update(['photo_path' => 'staff-photos/a.jpg']);
        Storage::disk('private')->put('staff-photos/a.jpg', 'img');

        $this->get(route('staff.photo', $staff))->assertRedirect(route('login'));

        $midwife = $this->makeStaff(RoleName::Midwife, [], $this->clinic());
        $this->actingAs($midwife)->get(route('staff.photo', $staff))->assertForbidden();

        $this->actingAs($admin)->get(route('staff.photo', $staff))->assertOk();
        $this->assertFalse(file_exists(public_path('storage/staff-photos/a.jpg')));
    }
}
