<?php

namespace App\Http\Requests\Parents;

use App\Enums\Avatar;
use App\Models\ChildProfile;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ChildProfileRequest extends FormRequest
{
    public function authorize(): Response
    {
        $child = $this->route('child');

        return $child instanceof ChildProfile
            ? Gate::inspect('update', $child)
            : Gate::inspect('create', ChildProfile::class);
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('nickname'))) {
            $this->merge(['nickname' => Str::squish($this->input('nickname'))]);
        }
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            // Letters only (with the joiners Bangla needs), so a phone
            // number or an email address can't be typed here.
            'nickname' => ['bail', 'required', 'string', 'max:20', 'regex:/^\p{L}[\p{L}\p{M}\x{200C}\x{200D} .\-]*$/u'],
            'avatar' => ['required', Rule::enum(Avatar::class)],
            'class_id' => ['bail', 'required', 'integer', 'max:2147483647', Rule::exists('classes', 'id')],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['nickname.regex' => __('parents.children.nickname_letters')];
    }
}
