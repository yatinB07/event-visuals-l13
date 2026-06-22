<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Application\Events\DTOs\EventInputData;
use App\Domain\Events\Enums\EventStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

final class StoreEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'venue_name' => ['required', 'string', 'max:255'],
            'capacity' => ['nullable', 'integer', 'min:0'],
            'min_price' => ['nullable', 'numeric', 'min:0'],
            'currency' => ['required', 'string', 'size:3'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
            'status' => ['required', new Enum(EventStatus::class)],
            'type' => ['required', 'string', Rule::in(config('events.types'))],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'tags' => ['sometimes', 'array'],
            'tags.*' => ['string'],
        ];
    }

    public function toDto(?int $userId = null): EventInputData
    {
        return new EventInputData(
            title: $this->string('title')->toString(),
            description: $this->string('description')->toString(),
            venueName: $this->string('venue_name')->toString(),
            capacity: $this->filled('capacity') ? (int) $this->input('capacity') : null,
            minPrice: $this->filled('min_price') ? (float) $this->input('min_price') : null,
            currency: $this->string('currency')->toString(),
            startsAt: (int) strtotime($this->string('starts_at')->toString()),
            endsAt: $this->filled('ends_at') ? (int) strtotime($this->string('ends_at')->toString()) : null,
            status: EventStatus::from($this->string('status')->toString()),
            latitude: (float) $this->input('latitude'),
            longitude: (float) $this->input('longitude'),
            tags: $this->input('tags', []),
            userId: $userId,
            type: $this->string('type')->toString(),
        );
    }
}
