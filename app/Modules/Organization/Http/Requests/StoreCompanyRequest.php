<?php 

namespace App\Modules\Organization\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCompanyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:255',
            ],

            'code' => [
                'required',
                'string',
                'max:50',
                'alpha_dash',
                Rule::unique('companies', 'code'),
            ],

            'registration_number' => [
                'nullable',
                'string',
                'max:100',
            ],

            'status' => [
               // 'required',
                Rule::in(['active', 'inactive']),
            ],
        ];
    }
}