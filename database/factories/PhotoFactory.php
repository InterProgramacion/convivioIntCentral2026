<?php

namespace Database\Factories;

use App\Domain\Photos\Enums\PhotoStatus;
use App\Domain\Photos\Enums\PhotoTag;
use App\Domain\Photos\Models\Photo;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Photo>
 */
class PhotoFactory extends Factory
{
    protected $model = Photo::class;

    public function definition(): array
    {
        $key = Str::lower((string) Str::ulid());

        return [
            'disk' => 'photos',
            'path' => "originals/{$key}.jpg",
            'thumb_path' => "thumbs/{$key}.jpg",
            'mime' => 'image/jpeg',
            'size' => 900_000,
            'width' => 2048,
            'height' => 1536,
            'uploader_name' => fake()->firstName(),
            'caption' => null,
            'tag' => fake()->randomElement(PhotoTag::cases()),
            'status' => PhotoStatus::Published,
            'published_at' => now(),
        ];
    }

    public function uploading(): static
    {
        return $this->state(['status' => PhotoStatus::Uploading, 'published_at' => null]);
    }

    public function pending(): static
    {
        return $this->state(['status' => PhotoStatus::Pending, 'published_at' => null]);
    }

    public function hidden(): static
    {
        return $this->state(['status' => PhotoStatus::Hidden]);
    }
}
