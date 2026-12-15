<?php

namespace App\Domain\Photos\DTOs;

use App\Domain\Photos\Enums\PhotoTag;

final readonly class PhotoUploadData
{
    public function __construct(
        public string $mime,
        public int $size,
        public ?int $width,
        public ?int $height,
        public ?string $uploaderName,
        public ?string $caption,
        public ?PhotoTag $tag,
        public ?string $token,
        public string $ipHash,
    ) {}
}
