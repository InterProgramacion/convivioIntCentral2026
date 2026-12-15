<?php

namespace App\Domain\Photos\Commands;

use App\Domain\Photos\Actions\PruneStaleUploads;
use Illuminate\Console\Command;
use Symfony\Component\Console\Attribute\AsCommand;

#[AsCommand(name: 'photos:prune-stale', description: 'Elimina subidas de fotos que nunca se completaron')]
class PruneStaleUploadsCommand extends Command
{
    public function handle(PruneStaleUploads $prune): int
    {
        $this->info(__(':count subidas incompletas eliminadas.', ['count' => $prune->handle()]));

        return self::SUCCESS;
    }
}
