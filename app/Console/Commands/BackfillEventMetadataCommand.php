<?php

namespace App\Console\Commands;

use App\Infrastructure\Events\Services\NearestCityLocationResolver;
use App\Models\Event;
use App\Models\EventImage;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('events:backfill-metadata {--chunk=500 : Rows per batch}')]
#[Description('Backfill location_label, timezone and placeholder images for events missing them')]
class BackfillEventMetadataCommand extends Command
{
    private const PLACEHOLDER_COUNT = 6;

    public function handle(NearestCityLocationResolver $resolver): int
    {
        $chunk = (int) $this->option('chunk');
        $processed = 0;

        Event::whereNull('location_label')
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->chunkById($chunk, function ($events) use ($resolver, &$processed) {
                foreach ($events as $event) {
                    $location = $resolver->resolve((float) $event->latitude, (float) $event->longitude);

                    $event->update([
                        'location_label' => $location->label,
                        'timezone' => $location->timezone,
                    ]);

                    if ($event->images()->doesntExist()) {
                        $hash = abs(crc32($event->id));
                        $images = [];
                        for ($i = 0; $i < 2; $i++) {
                            $images[] = [
                                'event_id' => $event->id,
                                'path' => 'events/placeholders/'.(($hash + $i) % self::PLACEHOLDER_COUNT + 1).'.jpg',
                                'sort_order' => $i,
                                'created_at' => now(),
                                'updated_at' => now(),
                            ];
                        }
                        EventImage::insert($images);
                    }

                    $processed++;
                }

                $this->line("  Processed {$processed} events...");
            });

        $this->info("Backfill complete. {$processed} events updated.");

        return self::SUCCESS;
    }
}
