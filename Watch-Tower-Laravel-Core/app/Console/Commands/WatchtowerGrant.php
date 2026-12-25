<?php

namespace App\Console\Commands;

use App\Models\Program;
use App\Models\ProgramAccessGrant;
use App\Models\User;
use App\Support\Mongo;
use Illuminate\Console\Command;

class WatchtowerGrant extends Command
{
    protected $signature = 'watchtower:grant {email : User e-mail} {program_id : Program id} {role=researcher : admin|researcher|viewer}';
    protected $description = 'Grant program access to a user';

    public function handle(): int
    {
        $email = strtolower(trim((string) $this->argument('email')));
        $programId = trim((string) $this->argument('program_id'));
        $role = (string) $this->argument('role');

        if (! in_array($role, ['admin', 'researcher', 'viewer'], true)) {
            $this->error('Role must be admin, researcher or viewer.');
            return self::INVALID;
        }

        $user = User::query()->where('email', $email)->first();

        if ($user === null) {
            $this->error("User not found: {$email}");
            return self::FAILURE;
        }

        $program = Program::query()->whereIn('_id', Mongo::idVariants($programId))->first();

        if ($program === null) {
            $this->error("Program not found: {$programId}");
            return self::FAILURE;
        }

        $userId = (string) $user->getAuthIdentifier();
        $now = now()->toIso8601String();

        $grant = ProgramAccessGrant::query()->where('user_id', $userId)->whereIn('program_id', Mongo::idVariants($programId))->first();

        if ($grant === null) {
            $grant = new ProgramAccessGrant();

            $grant->forceFill([
                'user_id' => $userId,
                'program_id' => $programId,
                'role' => $role,
                'revoked_at' => null,
                'created_at' => $now,
                'updated_at' => $now,
                'granted_by' => 'console:watchtower:grant',
            ]);
        } else {
            $grant->forceFill([
                'role' => $role,
                'revoked_at' => null,
                'updated_at' => $now,
                'granted_by' => 'console:watchtower:grant',
            ]);
        }

        $grant->save();

        $this->info("Granted {$role} access to {$email} for program {$programId}.");

        return self::SUCCESS;
    }
}
