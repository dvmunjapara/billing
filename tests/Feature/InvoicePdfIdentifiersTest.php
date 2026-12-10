<?php

use App\Models\Address;
use App\Models\Company;
use App\Models\CompanySetting;
use App\Models\Customer;
use App\Models\CustomField;
use App\Models\Invoice;
use Database\Seeders\DatabaseSeeder;

it('renders identifiers from the invoice and customer and omits unanswered fields', function () {
    $this->seed(DatabaseSeeder::class);
    $company = Company::query()->sole();
    $company->update(['name' => 'Genesis Web', 'tax_id' => '24CNLPM6211R1ZH']);
    $company->address()->create(['city' => 'Ahmedabad']);
    CompanySetting::setSettings([
        'invoice_company_address_format' => '<h3>{COMPANY_NAME}</h3><p>GST No: {COMPANY_TAX}</p><p>{COMPANY_CITY}</p><p>{CUSTOM_INVOICE_LUT_NO:label}</p>',
        'invoice_billing_address_format' => '<p>{BILLING_ADDRESS_STREET_1}</p><p>{CUSTOM_CUSTOMER_GST_NO:label}</p>',
    ], $company->id);

    $customer = Customer::factory()->create();
    $invoice = Invoice::factory()->create(['customer_id' => $customer->id, 'recurring_invoice_id' => null]);
    $gst = CustomField::factory()->create(['type' => 'Input', 'label' => 'GST No', 'model_type' => 'Customer']);
    $lut = CustomField::factory()->create(['type' => 'Input', 'label' => 'LUT No', 'model_type' => 'Invoice']);

    expect($invoice->getCustomerBillingAddress())->toBeFalse();
    $customer->addCustomFields([['id' => $gst->id, 'value' => 'CUSTOMER-GST']]);
    expect($invoice->fresh()->getCustomerBillingAddress())->toContain('GST No: CUSTOMER-GST');

    $customer->addresses()->create(['type' => Address::BILLING_TYPE, 'address_street_1' => '42 Market Road']);
    $invoice->addCustomFields([['id' => $lut->id, 'value' => 'LUT/2026/001']]);
    expect($invoice->fresh()->getCompanyAddress())->toMatch('/Genesis Web.*GST No: 24CNLPM6211R1ZH.*Ahmedabad.*LUT No: LUT\/2026\/001/s');
    expect($invoice->fresh()->getCustomerBillingAddress())->toMatch('/42 Market Road.*GST No: CUSTOMER-GST/s');

    $invoice->updateCustomFields([['id' => $lut->id, 'value' => '   ']]);
    expect($invoice->fresh()->getCompanyAddress())->not->toContain('LUT No', 'CUSTOM_INVOICE');
});
