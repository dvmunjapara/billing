<?php

use App\Mail\TestMail;
use Illuminate\Mail\Markdown;

test('the installer and browser manifest use the same brand', function () {
    config(['app.name' => 'Acme Billing']);
    $this->withoutVite();

    $this->get('/installation')->assertOk()
        ->assertSee('<title>Acme Billing</title>', false)
        ->assertSee('name="application-name" content="Acme Billing"', false)
        ->assertSee('/favicons/orderstory.png')
        ->assertSee('/site.webmanifest');

    $this->get('http://billing.test/site.webmanifest')->assertOk()
        ->assertHeader('Content-Type', 'application/manifest+json')
        ->assertJsonPath('name', 'Acme Billing')
        ->assertJsonPath('icons.0.src', 'http://billing.test/favicons/orderstory.png');
});

test('the app shell replaces the legacy title and retains custom titles', function () {
    config(['app.name' => 'OrderStory']);
    $this->withoutVite();

    $this->view('app', ['admin_page_title' => 'InvoiceShelf'])
        ->assertSee('<title>OrderStory</title>', false);

    $this->view('app', ['admin_page_title' => 'Acme Portal'])
        ->assertSee('<title>Acme Portal</title>', false);
});

test('document emails render the app brand and retain the company header', function (string $document) {
    config(['app.name' => 'Acme Billing', 'app.url' => 'https://billing.example.com']);
    $markdown = app(Markdown::class);
    $view = 'emails.send.'.$document;
    $data = ['data' => [
        'company' => ['name' => 'Client Company', 'logo' => null],
        'body' => 'Document attached.',
        'attach' => ['data' => true],
    ]];

    $html = (string) $markdown->render($view, $data);
    $text = (string) $markdown->renderText($view, $data);

    expect($html)->toContain('Client Company', 'Acme Billing', '/favicons/orderstory.png', 'https://billing.example.com')
        ->not->toContain('invoiceshelf.com');
    expect($text)->toContain('Acme Billing')->not->toContain('<img');
})->with(['invoice', 'estimate', 'payment']);

test('test mail uses the app name and logo', function () {
    config(['app.name' => 'Acme Billing']);

    $mail = new TestMail('Delivery check', 'Test message');

    $mail->assertSeeInHtml('Test email from Acme Billing')
        ->assertSeeInHtml('/favicons/orderstory.png');
});
