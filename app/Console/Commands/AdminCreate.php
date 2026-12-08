<?php

namespace App\Console\Commands;

use App\Models\AdminUser;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

class AdminCreate extends Command
{
    protected $signature = 'admin:create {email}';

    protected $description = 'Create an administrator, or reset the password of an existing one';

    public function handle(): int
    {
        $email = $this->argument('email');
        $password = (string) $this->secret('Password (at least 12 characters)');

        $validator = Validator::make(compact('email', 'password'), ['email' => 'required|email', 'password' => 'required|min:12']);
        if ($validator->fails()) {
            $this->error($validator->errors()->first());

            return self::FAILURE;
        }

        AdminUser::updateOrCreate(['email' => $email], ['name' => 'Administrator', 'password' => $password]);
        $this->info('Saved.');

        return self::SUCCESS;
    }
}
