<?php

declare(strict_types=1);

namespace App\Http\Requests\Settings;

use App\Concerns\ProfileValidationRules;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class ProfileUpdateRequest extends FormRequest
{
    use ProfileValidationRules;

    /**
     * Prepare the data for validation. Broken UTF-8 stays as it is, so the
     * validation names it instead of the lowercasing replacing its bytes.
     */
    protected function prepareForValidation(): void
    {
        $email = $this->input('email');

        if (config('fortify.lowercase_usernames') && is_string($email) && mb_check_encoding($email, 'UTF-8')) {
            $this->merge(['email' => Str::lower($email)]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return $this->profileRules($this->user()->id);
    }
}
