<?php

namespace App\Http\Requests;

use App\Actions\Orientation\NormalizeOrientationTopics;
use Illuminate\Foundation\Http\FormRequest;

class SaveOrientationSessionDraftRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'presenter_ids' => ['array', 'max:10'],
            'presenter_ids.*' => ['integer', 'distinct'],
            'topics' => ['nullable', 'string', 'max:10000'],
            'session_duration_id' => ['nullable', 'integer'],
            'custom_duration' => ['nullable', 'string', 'max:255'],
            'delivery_method_id' => ['nullable', 'integer'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'presenter_ids' => __('orientation.form.presenters'),
            'presenter_ids.*' => __('orientation.form.presenter'),
            'topics' => __('orientation.form.topics'),
            'session_duration_id' => __('orientation.form.duration'),
            'custom_duration' => __('orientation.form.custom_duration'),
            'delivery_method_id' => __('orientation.form.delivery_method'),
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            '*.string' => __('orientation.validation.string'),
            '*.max' => __('orientation.validation.max'),
            '*.integer' => __('orientation.validation.integer'),
            '*.array' => __('orientation.validation.array'),
            '*.distinct' => __('orientation.validation.distinct'),
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'presenter_ids' => $this->input('presenter_ids', []),
            'topics' => $this->normalizedTopics(),
            'session_duration_id' => $this->integerOrNull('session_duration_id'),
            'custom_duration' => $this->trimmedStringOrOriginal('custom_duration'),
            'delivery_method_id' => $this->integerOrNull('delivery_method_id'),
        ]);
    }

    private function trimmedStringOrOriginal(string $key): mixed
    {
        $value = $this->input($key);

        if (! is_string($value)) {
            return $value;
        }

        $value = trim($value);

        return $value === '' ? null : $value;
    }

    private function integerOrNull(string $key): mixed
    {
        $value = $this->input($key);

        return $value === null || $value === '' ? null : $value;
    }

    private function normalizedTopics(): mixed
    {
        $value = $this->input('topics');

        if ($value !== null && ! is_string($value)) {
            return $value;
        }

        return app(NormalizeOrientationTopics::class)->handle($value);
    }
}
