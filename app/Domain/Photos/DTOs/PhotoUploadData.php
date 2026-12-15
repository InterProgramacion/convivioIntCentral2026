<?php

namespace App\Domain\Photos\DTOs;

final readonly class PhotoUploadData
{
    public function __construct(
        public string $mime,
        public int $size,
        public ?int $width,
        public ?int $height,
        public ?string $uploaderName,
        public ?string $caption,
        public ?string $tag,
        public ?string $token,
        public string $ipHash,
    ) {}
}
