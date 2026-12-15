<?php

namespace App\Domain\Photos\Exceptions;

use App\Domain\Photos\Enums\PhotoStatus;
use RuntimeException;

class InvalidPhotoTransition extends RuntimeException
{
    public static function for(PhotoStatus $from, PhotoStatus $to): self
    {
        return new self(__('No se puede pasar una foto de :from a :to.', [
            'from' => $from->label(),
            'to' => $to->label(),
        ]));
    }
}
