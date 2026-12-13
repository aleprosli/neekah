<?php

use App\Enums\Lindung\StaffRole;
use App\Models\Lindung\Category;
use App\Models\Lindung\Product;
use App\Models\Lindung\Staff;
use App\Support\Lindung\LindungSettings;
use Database\Seeders\LindungCategorySeeder;

beforeEach(function () {
    $this->seed(LindungCategorySeeder::class);
});

it('keeps the public pages closed until the panel opens them', function () {
    $this->get(route('lindung.index'))->assertNotFound();
    $this->get(route('lindung.categories.show', 'hibah'))->assertNotFound();
    $this->post(route('lindung.leads.store'))->assertNotFound();
});

it('lets lindung staff check the pages before launch, unindexed', function () {
    $staff = Staff::factory()->role(StaffRole::Editor)->create();

    $this->actingAs($staff->user)
        ->get(route('lindung.index'))
        ->assertOk()
        ->assertSee('noindex', false);
});

it('shows the five categories and the consultation form once open', function () {
    app(LindungSettings::class)->save(['enabled' => true]);

    $this->get(route('lindung.index'))
        ->assertOk()
        ->assertSee(['Hibah Takaful', 'Kad Perubatan', 'Penyakit Kritikal', 'Kemalangan Diri', 'Perlindungan Keluarga'])
        ->assertSee('data-vue="lindung-consultation-form"', false)
        ->assertDontSee('noindex', false);
});

it('serves the pages in english under /en', function () {
    app(LindungSettings::class)->save(['enabled' => true]);

    $this->get('/en/lindung/kad-perubatan')
        ->assertOk()
        ->assertSee('Medical Card')
        ->assertSee('What is Medical Card?');
});

it('answers 404 for an inactive category', function () {
    app(LindungSettings::class)->save(['enabled' => true]);
    Category::factory()->inactive()->create(['slug' => 'tersembunyi']);

    $this->get(route('lindung.categories.show', 'tersembunyi'))->assertNotFound();
});

it('shows only published products on a category page', function () {
    app(LindungSettings::class)->save(['enabled' => true]);
    $category = Category::where('slug', 'hibah')->sole();
    Product::factory()->published()->for($category)->create(['name' => 'Pelan Hibah Diluluskan']);
    Product::factory()->for($category)->create(['name' => 'Pelan Masih Draf']);

    $this->get(route('lindung.categories.show', $category))
        ->assertOk()
        ->assertSee('Pelan Hibah Diluluskan')
        ->assertDontSee('Pelan Masih Draf');
});

it('sends anyone opening the thank-you page directly back to the landing page', function () {
    app(LindungSettings::class)->save(['enabled' => true]);

    $this->get(route('lindung.received'))->assertRedirect(route('lindung.index'));
});

it('links the footer to lindung only once it is open', function () {
    $this->get(route('landing'))->assertDontSee(route('lindung.index'));

    app(LindungSettings::class)->save(['enabled' => true]);

    $this->get(route('landing'))->assertSee(route('lindung.index'));
});

it('opens the form at the top of a category page with that category already chosen', function () {
    app(LindungSettings::class)->save(['enabled' => true]);

    $this->get(route('lindung.categories.show', 'kemalangan-diri'))
        ->assertOk()
        ->assertSeeInOrder(['id="konsultasi"', 'data-vue="lindung-consultation-form"', __('lindung.category.consider_title')], false)
        ->assertViewHas('form', fn (array $form): bool => $form['old']['category'] === 'kemalangan-diri');
});
