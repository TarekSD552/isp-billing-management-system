<?php

namespace App\Console\Commands;

use App\Models\PlatformUser;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class ResetPlatformPasswordCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'platform:reset-password
                            {username? : The Platform Owner username or email (defaults to primary platform owner)}
                            {--password= : The new password to set (will prompt securely if omitted)}
                            {--generate : Generate a secure random password}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Securely reset the password for a SaaS Master Platform Owner account';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $input = $this->argument('username');

        if ($input !== null && $input !== '') {
            $lower = strtolower(trim((string) $input));
            $platformUser = PlatformUser::where('username', $input)
                ->orWhereRaw('LOWER(username) = ?', [$lower])
                ->orWhere('email', $input)
                ->orWhereRaw('LOWER(email) = ?', [$lower])
                ->first();
        } else {
            $platformUser = PlatformUser::where('role', 'platform_owner')->first()
                ?? PlatformUser::first();
        }

        if (! $platformUser) {
            $this->error('Platform Owner account not found.');

            return self::FAILURE;
        }

        $newPassword = $this->option('password');

        if ($this->option('generate')) {
            $newPassword = Str::password(16, true, true, false, false);
            $this->line("Generated temporary password for Platform Owner [{$platformUser->username}].");
            $this->line("New Password: {$newPassword}");
        } elseif (empty($newPassword)) {
            $newPassword = $this->secret('Enter new Platform Owner password');
            $confirmation = $this->secret('Confirm new Platform Owner password');

            if ($newPassword !== $confirmation) {
                $this->error('Password confirmation does not match.');

                return self::FAILURE;
            }
        }

        if (strlen((string) $newPassword) < 8) {
            $this->error('The password must be at least 8 characters in length.');

            return self::FAILURE;
        }

        $platformUser->password = Hash::make($newPassword);
        $platformUser->save();

        $this->info("Platform Owner [{$platformUser->username}] password has been securely reset.");

        return self::SUCCESS;
    }
}
