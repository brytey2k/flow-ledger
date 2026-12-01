<?php

declare(strict_types=1);

namespace App\Http\Requests\Tenant;

use App\Enums\Tenant\PermissionKey;
use Illuminate\Foundation\Http\FormRequest;

/** Turning the workspace's "require two-step verification" setting on or off. */
class TwoStepRequirementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can(PermissionKey::ManageUserPermissions->value) ?? false;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'require_two_step' => ['required', 'boolean'],
        ];
    }
}
