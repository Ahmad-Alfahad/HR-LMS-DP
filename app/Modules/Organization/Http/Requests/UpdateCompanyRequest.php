<?php

namespace App\Modules\Organization\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCompanyRequest extends FormRequest
{
    public function authorize(): bool 
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $company = $this->route('company');
        return [
           'name' => [
            'sometimes',
            'required',
            'string',
            'max:50',
           ],
           'code' => [
            'sometimes',
            'required',
            'string',
            'max:50',
            'alpha_dash',
            Rule::unique('companies', 'code')->ignore($company->id),
           ],
           'registration_number' => [
            'sometimes',
            'nullable',
            'string',
            'max:100',
           ],
           'status' => [
            'sometimes',
            //'required',
            Rule::in(['active', 'inactive']),
           ],
        ];
    }
}