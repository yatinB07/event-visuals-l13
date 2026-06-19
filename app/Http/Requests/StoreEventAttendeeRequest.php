<?php

namespace App\Http\Requests;

use App\Application\Events\DTOs\RegisterAttendeeData;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreEventAttendeeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
        ];
    }

    public function toDto(): RegisterAttendeeData
    {
        return new RegisterAttendeeData(
            name: $this->string('name')->toString(),
            email: $this->string('email')->toString(),
        );
    }
}
