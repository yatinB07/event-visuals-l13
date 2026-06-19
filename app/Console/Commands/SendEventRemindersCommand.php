<?php

namespace App\Console\Commands;

use App\Application\Events\Actions\SendEventRemindersAction;
use App\Domain\Events\Enums\ReminderType;
use Carbon\CarbonImmutable;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('events:send-reminders')]
#[Description('Dispatch reminder emails for events starting within the reminder windows')]
class SendEventRemindersCommand extends Command
{
    public function handle(SendEventRemindersAction $action): int
    {
        $now = CarbonImmutable::now();

        foreach (ReminderType::cases() as $type) {
            $dispatched = $action->execute($type, $now);
            $this->line("  [{$type->labelForMail()}] dispatched {$dispatched} reminder(s).");
        }

        $this->info('Event reminders processed.');

        return self::SUCCESS;
    }
}
