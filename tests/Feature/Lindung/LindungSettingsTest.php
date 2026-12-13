<?php

use App\Enums\Lindung\StaffRole;
use App\Models\Lindung\AuditLog;
use App\Models\Lindung\Staff;
use App\Support\Lindung\LindungSettings;
use Database\Seeders\LindungCategorySeeder;

it('opens the public pages from the panel and logs the change', function () {
    $this->seed(LindungCategorySeeder::class);
    $admin = Staff::factory()->role(StaffRole::Admin)->create()->user;

    $this->actingAs($admin)
        ->put(route('lindung.panel.settings.update'), ['enabled' => '1', 'notice_version' => '2027-01', 'agency_name' => 'Agensi Contoh'])
        ->assertSessionHasNoErrors();

    expect(app(LindungSettings::class)->isEnabled())->toBeTrue()
        ->and(AuditLog::sole())
        ->action->toBe('settings.updated')
        ->new_values->toMatchArray(['enabled' => true, 'notice_version' => '2027-01', 'agency_name' => 'Agensi Contoh']);

    auth()->logout();
    $this->get(route('lindung.index'))->assertOk()->assertSee('Agensi Contoh');
});

it('keeps managers out of the settings', function () {
    $manager = Staff::factory()->role(StaffRole::Manager)->create()->user;

    $this->actingAs($manager)->get(route('lindung.panel.settings.edit'))->assertForbidden();
    $this->actingAs($manager)->put(route('lindung.panel.settings.update'), ['notice_version' => 'x'])->assertForbidden();
});
