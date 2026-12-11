<?php

namespace App\Http\Requests;

use App\Support\InvoicePdfAppearance;
use Illuminate\Foundation\Http\FormRequest;

class InvoicePdfAppearanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        $company = $this->route('company');

        return $this->user()->hasCompany($company->id)
            && $this->user()->can('manage company', $company);
    }

    public function rules(): array
    {
        return [
            'appearance' => ['present', 'array:'.implode(',', array_keys(InvoicePdfAppearance::DEFAULTS))],
            ...collect(InvoicePdfAppearance::rules())->mapWithKeys(
                fn (array $rules, string $key): array => ['appearance.'.$key => $rules]
            )->all(),
        ];
    }

    public function appearance(): array
    {
        return $this->validated('appearance') + InvoicePdfAppearance::DEFAULTS;
    }
}
