<?php

namespace App\Console\Commands;

use App\Models\Admin;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('school:make-super-admin {email}')]
#[Description('Designate an active school admin as a super admin')]
class PromoteAdminToSuperAdmin extends Command
{
    public function handle(): int
    {
        $admin = Admin::query()->where('email', $this->argument('email'))->first();

        if (! $admin) {
            $this->error('No admin account matches that email address.');

            return self::FAILURE;
        }

        if ($admin->status !== 'active') {
            $this->error('Activate the admin account before designating it as a super admin.');

            return self::FAILURE;
        }

        $admin->forceFill(['super_admin' => true])->save();
        $admin->assignRole('Admin');

        $this->info('The admin account is now a super admin.');

        return self::SUCCESS;
    }
}
