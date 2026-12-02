<?php

namespace App\Console\Commands;

use App\Actions\Household\CreateHouseholdWithInvitedOwner;
use App\Concerns\ProfileValidationRules;
use Illuminate\Console\Command;
use Illuminate\Contracts\Console\PromptsForMissingInput;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class CreateHousehold extends Command implements PromptsForMissingInput
{
    use ProfileValidationRules;

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'household:create
        {name : The owner\'s full name}
        {email : The owner\'s email address; they get a link to set their password}
        {--household= : The household\'s name (default: "<name>\'s household")}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create a household with its owner, who is emailed a link to set their password';

    /**
     * Prompt for missing input arguments using the returned questions.
     *
     * @return array<string, string>
     */
    protected function promptForMissingArgumentsUsing(): array
    {
        return [
            'name' => 'What is the owner\'s full name?',
            'email' => 'What is the owner\'s email address?',
        ];
    }

    /**
     * Execute the console command.
     */
    public function handle(CreateHouseholdWithInvitedOwner $createHousehold): int
    {
        $input = [
            'name' => trim((string) $this->argument('name')),
            'email' => trim((string) $this->argument('email')),
            'household_name' => is_string($this->option('household')) && trim($this->option('household')) !== ''
                ? trim($this->option('household'))
                : null,
        ];

        if (config('fortify.lowercase_usernames')) {
            $input['email'] = Str::lower($input['email']);
        }

        $validator = Validator::make($input, [
            ...$this->profileRules(),
            'household_name' => ['nullable', 'string', 'max:255'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->components->error($error);
            }

            return self::FAILURE;
        }

        $owner = $createHousehold->handle([
            'name' => $input['name'],
            'email' => $input['email'],
            'household_name' => $input['household_name'],
        ]);

        $this->components->info(sprintf(
            'Created "%s" with owner %s <%s>. A link to set their password was emailed.',
            $owner->currentHousehold()?->name,
            $owner->name,
            $owner->email,
        ));

        return self::SUCCESS;
    }
}
