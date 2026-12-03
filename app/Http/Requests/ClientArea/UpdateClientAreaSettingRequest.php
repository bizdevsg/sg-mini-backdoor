<?php

namespace App\Http\Requests\ClientArea;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateClientAreaSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage-user-management') ?? false;
    }

    /**
     * @return array<string, array<int, \Illuminate\Contracts\Validation\ValidationRule|string>>
     */
    public function rules(): array
    {
        return [
            'target' => ['required', 'string', Rule::in([
                'dev',
                'prod',
                'tawk_to_dev',
                'tawk_to_prod',
                'trade_pilot_dev',
                'trade_pilot_prod',
                'notification_dry_run_prod',
                'notification_dry_run_uat',
            ])],
            'enabled' => ['required', 'boolean'],
        ];
    }
}
