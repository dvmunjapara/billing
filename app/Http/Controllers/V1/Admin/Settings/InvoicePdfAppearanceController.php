<?php

namespace App\Http\Controllers\V1\Admin\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\InvoicePdfAppearanceRequest;
use App\Models\Address;
use App\Models\Company;
use App\Models\CompanySetting;
use App\Models\Currency;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Support\InvoicePdfAppearance;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\App;

class InvoicePdfAppearanceController extends Controller
{
    public function show(Request $request, Company $company): JsonResponse
    {
        abort_unless($request->user()->hasCompany($company->id), 403);
        $this->authorize('manage company', $company);

        return response()->json([
            'appearance' => InvoicePdfAppearance::forCompany($company->id),
            'defaults' => InvoicePdfAppearance::DEFAULTS,
            'layouts' => InvoicePdfAppearance::LAYOUTS,
            'fonts' => InvoicePdfAppearance::FONTS,
            'paper_sizes' => InvoicePdfAppearance::PAPER_SIZES,
        ]);
    }

    public function update(InvoicePdfAppearanceRequest $request, Company $company): JsonResponse
    {
        $appearance = $request->appearance();

        $company_id = $company->id;
        $company->getConnection()->transaction(function () use ($appearance, $company_id): void {
            Company::query()->lockForUpdate()->findOrFail($company_id);
            CompanySetting::setSettings([
                InvoicePdfAppearance::SETTING => json_encode($appearance, JSON_THROW_ON_ERROR),
            ], $company_id);
        }, attempts: 3);

        return response()->json(['appearance' => $appearance]);
    }

    public function preview(InvoicePdfAppearanceRequest $request, Company $company): Response
    {
        $invoice = $this->sampleInvoice($company);
        $locale = App::getLocale();

        try {
            $pdf = $invoice->getPDFData($request->appearance())->output();
        } finally {
            App::setLocale($locale);
        }

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="sample-invoice.pdf"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    private function sampleInvoice(Company $company): Invoice
    {
        $currency = Currency::find(CompanySetting::getSetting('currency', $company->id)) ?? Currency::firstOrFail();
        $customer = new Customer(['name' => __('invoice_pdf_sample_customer')]);
        $customer->setRelation('company', $company);
        $customer->setRelation('currency', $currency);

        $customer->setRelation('billingAddress', new Address([
            'name' => $customer->name,
            'address_street_1' => '24 Market Street',
            'city' => 'Springfield',
        ]));
        $customer->setRelation('shippingAddress', new Address([
            'name' => $customer->name,
            'address_street_1' => '18 Station Road',
            'city' => 'Springfield',
        ]));

        $invoice = new Invoice([
            'company_id' => $company->id,
            'template_name' => 'invoice1',
            'invoice_number' => 'INV-SAMPLE',
            'invoice_date' => now()->toDateTimeString(),
            'due_date' => now()->addDays(30)->toDateString(),
            'sub_total' => 95000,
            'total' => 95000,
            'due_amount' => 95000,
            'paid_status' => Invoice::STATUS_UNPAID,
            'notes' => __('invoice_pdf_sample_note'),
        ]);

        $invoice->setRelation('company', $company);
        $invoice->setRelation('customer', $customer);
        $invoice->setRelation('items', collect([
            new InvoiceItem([
                'name' => __('invoice_pdf_sample_consulting'),
                'description' => __('invoice_pdf_sample_consulting_description'),
                'quantity' => 2,
                'price' => 35000,
                'total' => 70000,
            ]),
            new InvoiceItem([
                'name' => __('invoice_pdf_sample_report'),
                'description' => __('invoice_pdf_sample_report_description'),
                'quantity' => 1,
                'price' => 25000,
                'total' => 25000,
            ]),
        ]));

        return $invoice;
    }
}
