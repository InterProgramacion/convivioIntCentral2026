<?php

namespace App\Domain\Photos\Models;

use App\Domain\Photos\Enums\PhotoStatus;
use App\Models\User;
use Database\Factories\PhotoFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * @property string $id
 * @property string $disk
 * @property string $path
 * @property string $thumb_path
 * @property string $mime
 * @property int|null $size
 * @property int|null $width
 * @property int|null $height
 * @property string|null $uploader_name
 * @property string|null $caption
 * @property PhotoStatus $status
 * @property string|null $ip_hash
 * @property int|null $moderated_by
 * @property Carbon|null $moderated_at
 * @property Carbon|null $published_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 */
#[UseFactory(PhotoFactory::class)]
class Photo extends Model
{
    /** @use HasFactory<PhotoFactory> */
    use HasFactory, HasUlids, SoftDeletes;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'status' => PhotoStatus::class,
            'size' => 'integer',
            'width' => 'integer',
            'height' => 'integer',
            'moderated_at' => 'datetime',
            'published_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function moderator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'moderated_by');
    }

    /**
     * @param  Builder<Photo>  $query
     */
    public function scopePublished(Builder $query): void
    {
        $query->where('status', PhotoStatus::Published);
    }

    public function url(): string
    {
        return Storage::disk($this->disk)->url($this->path);
    }

    public function thumbUrl(): string
    {
        return Storage::disk($this->disk)->url($this->thumb_path);
    }
}
