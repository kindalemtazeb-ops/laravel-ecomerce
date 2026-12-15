<?php

namespace App\Console\Commands;

use App\Mail\VendorOnboardingReminder;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class RemindIncompleteVendors extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'vendors:remind-incomplete';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send reminder emails to incomplete vendor accounts created at least 2 hours ago.';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $cutoff = now()->subHours(2);
        $sentCount = 0;

        User::query()
            ->where('role', 'vendor')
            ->whereNull('onboarding_reminder_sent_at')
            ->where('created_at', '<=', $cutoff)
            ->whereDoesntHave('vendor')
            ->where(function (Builder $query): void {
                $query->whereNull('vendor_onboarding_completed_at')
                    ->orWhereNull('vendor_business_information_completed_at')
                    ->orWhereNull('vendor_primary_contact_completed_at');
            })
            ->chunkById(100, function ($vendors) use (&$sentCount): void {
                foreach ($vendors as $vendor) {
                    try {
                        Mail::to($vendor->email)->send(new VendorOnboardingReminder($vendor));

                        $vendor->forceFill([
                            'onboarding_reminder_sent_at' => now(),
                        ])->save();

                        $sentCount++;
                    } catch (Throwable $exception) {
                        Log::error('Failed to send incomplete vendor onboarding reminder.', [
                            'user_id' => $vendor->id,
                            'email' => $vendor->email,
                            'error' => $exception->getMessage(),
                        ]);

                        $this->error("Failed to send reminder to {$vendor->email}: {$exception->getMessage()}");
                    }
                }
            });

        $this->info("Sent {$sentCount} vendor onboarding reminder(s).");

        return self::SUCCESS;
    }
}
