<?php

namespace App\Http\Requests;

use App\Exceptions\ApiException;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class ListAuditEventsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function validationData(): array
    {
        return $this->query();
    }

    public function rules(): array
    {
        return [
            'entityType' => ['sometimes', 'string'],
            'entityId' => ['sometimes', 'uuid'],
            'periodStart' => ['sometimes', 'date_format:Y-m-d'],
            'periodEnd' => ['sometimes', 'date_format:Y-m-d'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->has('periodStart')
                    || $validator->errors()->has('periodEnd')) {
                    return;
                }

                $periodStart = $this->query('periodStart');
                $periodEnd = $this->query('periodEnd');

                if (is_string($periodStart)
                    && is_string($periodEnd)
                    && $periodEnd < $periodStart) {
                    $validator->errors()->add(
                        'periodEnd',
                        'periodEnd tidak boleh sebelum periodStart',
                    );
                }
            },
        ];
    }

    protected function failedValidation(Validator $validator)
    {
        if ($validator->errors()->has('periodStart')
            || $validator->errors()->has('periodEnd')) {
            throw new ApiException(
                400,
                'INVALID_PERIOD',
                'Periode audit tidak valid atau periodEnd lebih awal dari periodStart',
            );
        }

        parent::failedValidation($validator);
    }
}
