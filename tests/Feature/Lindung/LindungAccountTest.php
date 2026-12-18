<?php

use App\Enums\Lindung\ApplicationStatus;
use App\Enums\Lindung\ConsentType;
use App\Models\Lindung\Application;
use App\Models\Lindung\Consent;
use App\Models\Lindung\Customer;
use App\Models\Lindung\Lead;
use App\Models\User;

/**
 * A signed-in customer's own Lindung page: their requests and nothing else,
 * and the marketing choice they can change at any time.
 */
it('shows a customer their own requests and applications past the draft', function () {
    $account = User::factory()->create();
    $lead = Lead::factory()->for(Customer::factory()->for($account))->create();
    $shown = Application::factory()->status(ApplicationStatus::Submitted)->for($lead)->create(['plan_name' => 'Pelan Nampak']);
    Application::factory()->status(ApplicationStatus::Draft)->for($lead)->create(['plan_name' => 'Pelan Draf']);
    $someoneElse = Lead::factory()->create();

    $this->actingAs($account)
        ->get(route('lindung.account.index'))
        ->assertOk()
        ->assertSee($lead->lead_reference)
        ->assertSee('Pelan Nampak')
        ->assertDontSee('Pelan Draf')
        ->assertDontSee($someoneElse->lead_reference);
});

it('sends a guest to sign in', function () {
    $this->get(route('lindung.account.index'))->assertRedirect(route('login'));
});

it('records a new marketing decision rather than changing the old one', function () {
    $account = User::factory()->create();
    $customer = Customer::factory()->for($account)->create();

    $this->actingAs($account)->post(route('lindung.account.marketing'), ['marketing' => '1'])->assertSessionHasNoErrors();
    $this->actingAs($account)->post(route('lindung.account.marketing'), ['marketing' => '0'])->assertSessionHasNoErrors();

    $decisions = Consent::where('customer_id', $customer->id)->where('consent_type', ConsentType::Marketing)->orderBy('id')->pluck('accepted')->all();
    expect($decisions)->toBe([true, false]);

    $this->actingAs($account)->get(route('lindung.account.index'))->assertViewHas('marketing', false);
});
