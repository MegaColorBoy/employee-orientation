<?php

namespace App\Http\Requests;

class SubmitOrientationSessionRequest extends SaveOrientationSessionDraftRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'presenter_ids' => ['required', 'array', 'min:1', 'max:10'],
            'presenter_ids.*' => ['integer', 'distinct'],
            'topics' => ['required', 'string', 'max:10000'],
            'session_duration_id' => ['required', 'integer'],
            'custom_duration' => ['nullable', 'string', 'max:255'],
            'delivery_method_id' => ['required', 'integer'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            ...parent::messages(),
            '*.required' => __('orientation.validation.required'),
        ];
    }
}
