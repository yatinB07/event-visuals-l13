<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Models\Event;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

final class StoreEventImageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        /** @var array<int, string> $allowedMimes */
        $allowedMimes = config('events.upload.allowed_mimes', ['jpg', 'jpeg', 'png', 'webp']);

        return [
            'image' => [
                'required',
                'file',
                'image',
                'mimes:'.implode(',', $allowedMimes),
                'max:'.(int) config('events.upload.max_size_kb', 4096),
            ],
        ];
    }

    /**
     * Hook into the validator after the standard rules run to enforce the
     * per-event image count limit (returns a 422 if the event is full).
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v): void {
            /** @var Event|null $event */
            $event = $this->route('event');

            if ($event === null) {
                return;
            }

            $max = (int) config('events.upload.max_per_event', 8);

            if ($event->images()->count() >= $max) {
                $v->errors()->add(
                    'image',
                    "The event already has the maximum of {$max} images allowed.",
                );
            }
        });
    }
}
