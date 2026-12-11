<?php

use App\Models\Company;
use App\Models\CompanySetting;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    config(['pdf.driver' => 'dompdf']);
    $this->company = Company::query()->sole();
    $this->endpoint = "/api/v1/companies/{$this->company->id}/invoice-pdf";
    $this->withHeader('company', (string) $this->company->id);
});

it('returns the layout defaults and saves appearance for the active company', function () {
    $owner = $this->company->owner;
    $other = Company::factory()->create(['owner_id' => $owner->id]);
    $owner->companies()->attach($other);
    Sanctum::actingAs($owner);

    $this->getJson($this->endpoint)->assertOk()->assertJsonPath('appearance.layout', null);

    $this->putJson($this->endpoint, ['appearance' => ['layout' => 'invoice2', 'show_notes' => false]])
        ->assertOk()
        ->assertJsonPath('appearance.show_notes', false);

    $this->getJson($this->endpoint)->assertOk()->assertJsonPath('appearance.layout', 'invoice2');

    $this->getJson("/api/v1/companies/{$other->id}/invoice-pdf")
        ->assertOk()
        ->assertJsonPath('appearance.layout', null);
});

it('keeps a draft bound to its company after the shared selection changes', function () {
    $owner = $this->company->owner;
    $other = Company::factory()->create(['owner_id' => $owner->id]);
    $owner->companies()->attach($other);
    Sanctum::actingAs($owner);

    $this->getJson($this->endpoint)->assertOk();

    $this->withHeader('company', (string) $other->id)
        ->putJson($this->endpoint, ['appearance' => ['layout' => 'invoice2']])
        ->assertOk();

    $this->getJson($this->endpoint)->assertJsonPath('appearance.layout', 'invoice2');
    $this->getJson("/api/v1/companies/{$other->id}/invoice-pdf")->assertJsonPath('appearance.layout', null);
});

it('rejects the editor requests after membership in its company is removed', function () {
    $owner = $this->company->owner;
    $other = Company::factory()->create(['owner_id' => $owner->id]);
    $owner->companies()->attach($other);
    Sanctum::actingAs($owner);

    $this->getJson($this->endpoint)->assertOk();
    $owner->companies()->detach($this->company);

    $this->getJson($this->endpoint)->assertForbidden();
    $this->putJson($this->endpoint, ['appearance' => ['layout' => 'invoice2']])->assertForbidden();
    $this->postJson($this->endpoint.'/preview', ['appearance' => []])->assertForbidden();
    $this->getJson("/api/v1/companies/{$other->id}/invoice-pdf")->assertJsonPath('appearance.layout', null);
});

it('rejects invalid appearance options before they reach the renderer', function () {
    Sanctum::actingAs($this->company->owner);

    $this->putJson($this->endpoint, ['appearance' => [
        'layout' => 'custom',
        'accent_color' => 'red',
        'paper_size' => 'legal',
        'font' => 'unknown',
        'logo_height' => 100,
        'show_notes' => 'unknown',
        'footer' => str_repeat('a', 351),
    ]])->assertUnprocessable()->assertJsonValidationErrors([
        'appearance.layout', 'appearance.accent_color', 'appearance.paper_size', 'appearance.font',
        'appearance.logo_height', 'appearance.show_notes', 'appearance.footer',
    ]);

    $this->postJson($this->endpoint.'/preview', ['appearance' => ['custom_css' => '']])
        ->assertUnprocessable()->assertJsonValidationErrors('appearance');
});

it('requires company ownership to read, save, or preview appearance', function () {
    $member = User::factory()->create(['role' => 'user']);
    $member->companies()->attach($this->company);
    Sanctum::actingAs($member);

    $this->getJson($this->endpoint)->assertForbidden();
    $this->putJson($this->endpoint, ['appearance' => []])->assertForbidden();
    $this->postJson($this->endpoint.'/preview', ['appearance' => []])->assertForbidden();
});

it('requires authentication for the sample PDF', function () {
    $this->postJson($this->endpoint.'/preview', ['appearance' => []])->assertUnauthorized();
});

it('keeps the profile behind its dedicated settings endpoint', function () {
    Sanctum::actingAs($this->company->owner);

    $this->postJson('/api/v1/company/settings', ['settings' => [
        'invoice_pdf_appearance' => '{"layout":"invoice3"}',
    ]])->assertOk();

    $this->getJson($this->endpoint)->assertOk()->assertJsonPath('appearance.layout', null);
});

it('renders a Letter sample with unsaved settings in an empty company', function (string $layout) {
    Sanctum::actingAs($this->company->owner);

    $response = $this->postJson($this->endpoint.'/preview', ['appearance' => [
        'layout' => $layout,
        'paper_size' => 'letter',
        'accent_color' => '#204080',
        'footer' => 'Sample payment instructions',
    ]])->assertOk()->assertHeader('Content-Type', 'application/pdf');

    expect($response->getContent())->toStartWith('%PDF-')->toMatch('/\/MediaBox\s*\[0(?:\.0+)? 0(?:\.0+)? 612(?:\.0+)? 792(?:\.0+)?\]/');
    expect(Invoice::count())->toBe(0);
    $this->getJson($this->endpoint)->assertOk()->assertJsonPath('appearance.paper_size', null);
})->with(['invoice1', 'invoice2', 'invoice3']);

it('uses the chosen typeface while keeping Thai glyphs in the generated PDF', function (string $layout) {
    Sanctum::actingAs($this->company->owner);
    CompanySetting::setSettings(['language' => 'th'], $this->company->id);

    $response = $this->postJson($this->endpoint.'/preview', ['appearance' => [
        'layout' => $layout,
        'font' => 'DejaVu Serif',
        'footer' => 'Payment details ทดสอบ',
    ]])->assertOk();

    expect($response->getContent())
        ->toStartWith('%PDF-')
        ->toMatch('/\/BaseFont\s+\/[^\s]*DejaVuSerif/')
        ->toMatch('/\/BaseFont\s+\/[^\s]*THSarabunNew/i');
})->with(['invoice1', 'invoice2', 'invoice3']);

it('renders a zero footer on every layout', function (string $layout) {
    Sanctum::actingAs($this->company->owner);
    $customer = Customer::factory()->create(['company_id' => $this->company->id]);
    $invoice = Invoice::factory()->for($customer)->create([
        'template_name' => $layout,
        'recurring_invoice_id' => null,
    ]);

    $this->putJson($this->endpoint, ['appearance' => ['footer' => '0']])->assertOk();

    $this->get('/invoices/pdf/'.$invoice->unique_hash.'?preview')
        ->assertOk()
        ->assertSee('<div class="invoice-footer">0</div>', false);
})->with(['invoice1', 'invoice2', 'invoice3']);

it('applies saved appearance to existing invoice rendering and resets to its selected layout', function () {
    Sanctum::actingAs($this->company->owner);
    $customer = Customer::factory()->create(['company_id' => $this->company->id]);
    $customer->addresses()->create(['type' => 'shipping', 'address_street_1' => 'Shipping destination']);
    $invoice = Invoice::factory()->for($customer)->create([
        'template_name' => 'invoice1',
        'recurring_invoice_id' => null,
        'notes' => 'Original invoice notes',
    ]);
    InvoiceItem::factory()->for($invoice)->create([
        'recurring_invoice_id' => null,
        'description' => 'Original item description',
    ]);
    $url = '/invoices/pdf/'.$invoice->unique_hash;

    $this->putJson($this->endpoint, ['appearance' => [
        'layout' => 'invoice2',
        'accent_color' => '#204080',
        'font' => 'DejaVu Serif',
        'paper_size' => 'letter',
        'show_shipping_address' => false,
        'show_item_numbers' => false,
        'show_item_descriptions' => false,
        'show_notes' => false,
        'footer' => '<b>Payment instructions</b>',
    ]])->assertOk();

    $this->get($url.'?preview')->assertOk()
        ->assertSee('header-section-right invoice-details-container', false)
        ->assertSee('background: #204080', false)
        ->assertSee('font-family: "DejaVu Serif"', false)
        ->assertSee('&lt;b&gt;Payment instructions&lt;/b&gt;', false)
        ->assertDontSee('<b>Payment instructions</b>', false)
        ->assertDontSee('Shipping destination')
        ->assertDontSee('Original item description')
        ->assertDontSee('Original invoice notes')
        ->assertDontSee('item-table-heading">#</th>', false);

    $response = $this->get($url)->assertOk()->assertHeader('Content-Type', 'application/pdf');
    expect($response->getContent())->toStartWith('%PDF-')->toMatch('/\/MediaBox\s*\[0(?:\.0+)? 0(?:\.0+)? 612(?:\.0+)? 792(?:\.0+)?\]/');

    $this->putJson($this->endpoint, ['appearance' => []])->assertOk();
    $this->get($url.'?preview')->assertOk()
        ->assertDontSee('header-section-right invoice-details-container', false)
        ->assertSee('Original invoice notes')
        ->assertSee('Original item description')
        ->assertSee('Shipping destination');
});
