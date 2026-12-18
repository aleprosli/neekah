<?php

use App\Enums\Lindung\AppointmentStatus;
use App\Enums\Lindung\LicenseStatus;
use App\Enums\Lindung\StaffRole;
use App\Models\Lindung\AuditLog;
use App\Models\Lindung\Consultant;
use App\Models\Lindung\ConsultantLicense;
use App\Models\Lindung\Staff;
use App\Models\User;

/**
 * Consultants are appointed by an admin from existing Neekah accounts, and
 * can only be given leads once active with a verified registration in force.
 */
function consultantDetails(array $overrides = []): array
{
    return [
        'consultant_code' => 'NLC-001',
        'full_name' => 'Aisyah Rahman',
        'phone' => '012-345 6789',
        'email' => 'aisyah@agensi.test',
        ...$overrides,
    ];
}

it('appoints a consultant from an existing account and gives them the consultant role', function () {
    $admin = User::factory()->admin()->create();
    $account = User::factory()->create(['email' => 'aisyah@example.com']);

    $this->actingAs($admin)
        ->put(route('lindung.panel.consultants.store'), consultantDetails(['account_email' => 'aisyah@example.com']))
        ->assertRedirect();

    $consultant = Consultant::sole();
    expect($consultant->user_id)->toBe($account->id)
        ->and($consultant->phone)->toBe('+60123456789')
        ->and($consultant->appointment_status)->toBe(AppointmentStatus::Pending)
        ->and($account->fresh()->lindungRole())->toBe(StaffRole::Consultant)
        ->and(AuditLog::where('action', 'consultant.added')->exists())->toBeTrue();
});

it('keeps an existing panel role when that account becomes a consultant', function () {
    $manager = Staff::factory()->role(StaffRole::Manager)->create()->user;

    $this->actingAs(User::factory()->admin()->create())
        ->put(route('lindung.panel.consultants.store'), consultantDetails(['account_email' => $manager->email]))
        ->assertSessionHasNoErrors();

    expect($manager->fresh()->lindungRole())->toBe(StaffRole::Manager);
});

it('refuses to appoint the same account twice or an unknown email', function () {
    $admin = User::factory()->admin()->create();
    $existing = Consultant::factory()->create();

    $this->actingAs($admin)
        ->put(route('lindung.panel.consultants.store'), consultantDetails(['account_email' => $existing->user->email]))
        ->assertSessionHasErrors('account_email');

    $this->actingAs($admin)
        ->put(route('lindung.panel.consultants.store'), consultantDetails(['account_email' => 'nobody@example.com']))
        ->assertSessionHasErrors('account_email');
});

it('lets only an admin appoint consultants, and a manager see the roster', function () {
    $manager = Staff::factory()->role(StaffRole::Manager)->create()->user;
    $account = User::factory()->create();

    $this->actingAs($manager)->get(route('lindung.panel.consultants.index'))->assertOk();
    $this->actingAs($manager)
        ->put(route('lindung.panel.consultants.store'), consultantDetails(['account_email' => $account->email]))
        ->assertForbidden();

    $consultant = Staff::factory()->role(StaffRole::Consultant)->create()->user;
    $this->actingAs($consultant)->get(route('lindung.panel.consultants.index'))->assertForbidden();
});

it('records the dates when an appointment is activated and suspended', function () {
    $admin = User::factory()->admin()->create();
    $consultant = Consultant::factory()->create();

    $this->actingAs($admin)->put(route('lindung.panel.consultants.update', $consultant), consultantDetails(['appointment_status' => 'active']));
    expect($consultant->fresh()->appointed_at->isToday())->toBeTrue();

    $this->actingAs($admin)->put(route('lindung.panel.consultants.update', $consultant), consultantDetails(['appointment_status' => 'suspended']));
    expect($consultant->fresh())
        ->appointment_status->toBe(AppointmentStatus::Suspended)
        ->suspended_at->isToday()->toBeTrue();
    expect(AuditLog::where('action', 'consultant.updated')->count())->toBe(2);
});

it('makes a consultant assignable only with a verified registration in force', function () {
    $admin = User::factory()->admin()->create();
    $consultant = Consultant::factory()->create(['appointment_status' => AppointmentStatus::Active]);

    $this->actingAs($admin)->put(route('lindung.panel.consultants.licenses.store', $consultant), [
        'operator_name' => 'Takaful Contoh',
        'registration_number' => 'TA-123456',
        'qualification_type' => 'PCEFT',
        'valid_from' => today()->subMonth()->toDateString(),
    ])->assertSessionHasNoErrors();

    $license = ConsultantLicense::sole();
    expect($license->verification_status)->toBe(LicenseStatus::Pending)
        ->and($consultant->isAssignable())->toBeFalse();

    $this->actingAs($admin)
        ->post(route('lindung.panel.consultants.licenses.review', [$consultant, $license]), ['decision' => 'verified'])
        ->assertSessionHasNoErrors();

    expect($license->fresh()->verified_by)->toBe($admin->id)
        ->and($consultant->isAssignable())->toBeTrue()
        ->and(AuditLog::where('action', 'license.verified')->exists())->toBeTrue();
});

it('does not count an expired or rejected registration, or a suspended consultant', function () {
    $expired = Consultant::factory()->create(['appointment_status' => AppointmentStatus::Active]);
    ConsultantLicense::factory()->verified()->expired()->for($expired)->create();

    $rejected = Consultant::factory()->create(['appointment_status' => AppointmentStatus::Active]);
    ConsultantLicense::factory()->for($rejected)->create(['verification_status' => LicenseStatus::Rejected]);

    $suspended = Consultant::factory()->assignable()->create(['appointment_status' => AppointmentStatus::Suspended]);

    expect(Consultant::assignable()->count())->toBe(0)
        ->and($suspended->isAssignable())->toBeFalse();
});

it('only reviews a registration through its own consultant', function () {
    $admin = User::factory()->admin()->create();
    $license = ConsultantLicense::factory()->create();

    $this->actingAs($admin)
        ->post(route('lindung.panel.consultants.licenses.review', [Consultant::factory()->create(), $license]), ['decision' => 'verified'])
        ->assertNotFound();
});
