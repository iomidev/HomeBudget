<?php

namespace App\Console\Commands;

use App\Actions\Appointment\SendAppointmentReminders;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

class SendAppointmentRemindersCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'appointments:send-reminders';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Email members a reminder of their appointments starting within the next 24 hours';

    /**
     * Execute the console command. Scheduled every 15 minutes (routes/console.php).
     */
    public function handle(SendAppointmentReminders $sendAppointmentReminders): int
    {
        $sent = $sendAppointmentReminders->handle(CarbonImmutable::now());

        $this->info(trans_choice(':count appointment reminder sent.|:count appointment reminders sent.', $sent, ['count' => $sent]));

        return self::SUCCESS;
    }
}
