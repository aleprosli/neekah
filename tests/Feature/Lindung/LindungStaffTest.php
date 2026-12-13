<?php

use App\Enums\Lindung\StaffRole;
use App\Models\Lindung\AuditLog;
use App\Models\Lindung\Staff;
use App\Models\User;

it('appoints an existing account by email and logs it', function () {
    $admin = User::factory()->admin()->create();
    $person = User::factory()->create(['email' => 'perunding@example.com']);

    $this->actingAs($admin)
        ->put(route('lindung.panel.staff.store'), ['email' => 'perunding@example.com', 'role' => 'manager'])
        ->assertSessionHasNoErrors();

    expect($person->fresh()->lindungRole())->toBe(StaffRole::Manager)
        ->and($person->fresh()->isCustomer())->toBeTrue()
        ->and(AuditLog::sole()->action)->toBe('staff.added');
});

it('changes the role of someone already appointed', function () {
    $admin = User::factory()->admin()->create();
    $staff = Staff::factory()->role(StaffRole::Consultant)->create();

    $this->actingAs($admin)->put(route('lindung.panel.staff.store'), ['email' => $staff->user->email, 'role' => 'admin']);

    expect($staff->fresh()->role)->toBe(StaffRole::Admin)
        ->and(Staff::count())->toBe(1)
        ->and(AuditLog::sole())->action->toBe('staff.role_changed')->old_values->toBe(['role' => 'consultant']);
});

it('refuses an email with no neekah account', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->put(route('lindung.panel.staff.store'), ['email' => 'tiada@example.com', 'role' => 'manager'])
        ->assertSessionHasErrors(['email' => 'Tiada akaun Neekah yang aktif dengan emel ini.']);
});

it('does not give a neekah admin a staff row', function () {
    $other = User::factory()->admin()->create();

    $this->actingAs(User::factory()->admin()->create())
        ->put(route('lindung.panel.staff.store'), ['email' => $other->email, 'role' => 'consultant'])
        ->assertSessionHasErrors('email');

    expect(Staff::count())->toBe(0);
});

it('keeps managers out of staff management', function () {
    $manager = Staff::factory()->role(StaffRole::Manager)->create()->user;

    $this->actingAs($manager)
        ->put(route('lindung.panel.staff.store'), ['email' => User::factory()->create()->email, 'role' => 'admin'])
        ->assertForbidden();
});

it('takes access away, logs it and leaves the account alone', function () {
    $admin = User::factory()->admin()->create();
    $staff = Staff::factory()->role(StaffRole::Manager)->create();

    $this->actingAs($admin)->delete(route('lindung.panel.staff.destroy', $staff))->assertRedirect();

    expect(Staff::count())->toBe(0)
        ->and(User::find($staff->user_id))->not->toBeNull()
        ->and(AuditLog::sole()->action)->toBe('staff.removed');

    $this->actingAs($staff->user->fresh())->get(route('lindung.panel.dashboard'))->assertForbidden();
});

it('does not let a lindung admin remove their own access', function () {
    $staff = Staff::factory()->role(StaffRole::Admin)->create();

    $this->actingAs($staff->user)->delete(route('lindung.panel.staff.destroy', $staff))->assertForbidden();

    expect(Staff::count())->toBe(1);
});
