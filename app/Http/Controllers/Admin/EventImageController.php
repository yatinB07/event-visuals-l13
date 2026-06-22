<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Events\Actions\DeleteEventImageAction;
use App\Application\Events\Actions\ReorderEventImagesAction;
use App\Application\Events\Actions\StoreEventImageAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreEventImageRequest;
use App\Models\Event;
use App\Models\EventImage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;

final class EventImageController extends Controller
{
    public function store(
        StoreEventImageRequest $request,
        Event $event,
        StoreEventImageAction $action,
    ): RedirectResponse {
        /** @var UploadedFile $file */
        $file = $request->file('image');
        $action->execute($event, $file);

        return back()->with('flash', ['message' => 'Image uploaded successfully.']);
    }

    public function reorder(
        Request $request,
        Event $event,
        ReorderEventImagesAction $action,
    ): RedirectResponse {
        $validated = $request->validate([
            'ids' => ['required', 'array'],
            'ids.*' => ['integer'],
        ]);

        /** @var array<int, int> $ids */
        $ids = $validated['ids'];

        $action->execute($event, $ids);

        return back()->with('flash', ['message' => 'Images reordered successfully.']);
    }

    public function destroy(
        Event $event,
        EventImage $image,
        DeleteEventImageAction $action,
    ): RedirectResponse {
        // Prevent IDOR: ensure the image belongs to the event in the URL.
        abort_unless($image->event_id === $event->id, 404);

        $action->execute($image);

        return back()->with('flash', ['message' => 'Image deleted successfully.']);
    }
}
