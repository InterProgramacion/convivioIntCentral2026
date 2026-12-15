<?php

namespace App\Domain\Photos\Models;

use App\Domain\Photos\Enums\PhotoStatus;
use App\Domain\Photos\Enums\ReactionType;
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
 * @property int|null $thumb_size
 * @property int|null $width
 * @property int|null $height
 * @property string|null $uploader_name
 * @property string|null $caption
 * @property string|null $tag
 * @property-read PhotoTag|null $photoTag
 * @property int $reactions_tree
 * @property int $reactions_toast
 * @property int $reactions_heart
 * @property int $reactions_laugh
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
            'reactions_tree' => 'integer',
            'reactions_toast' => 'integer',
            'reactions_heart' => 'integer',
            'reactions_laugh' => 'integer',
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

    /**
     * @return array<string, int>
     */
    public function reactionCounts(): array
    {
        $counts = [];

        foreach (ReactionType::cases() as $type) {
            $counts[$type->value] = (int) $this->getAttribute($type->column());
        }

        return $counts;
    }

    /**
     * Inclinación fija por foto (entre -3° y 3°) para el efecto Polaroid.
     */
    public function tilt(): float
    {
        return round((crc32($this->id) % 61) / 10 - 3, 1);
    }

    /**
     * Datos que consume el muro y el visor en el navegador.
     *
     * @return array{id: string, url: string, thumb: string, author: string|null, message: string|null, tag: string|null, time: string|null, reactions: array<string, int>}
     */
    public function toWallArray(): array
    {
        return [
            'id' => $this->id,
            'url' => $this->url(),
            'thumb' => $this->thumbUrl(),
            'author' => $this->uploader_name,
            'message' => $this->caption,
            'tag' => $this->tagLabel(),
            'time' => $this->published_at?->diffForHumans(),
            'reactions' => $this->reactionCounts(),
        ];
    }

    /**
     * @return BelongsTo<PhotoTag, $this>
     */
    public function photoTag(): BelongsTo
    {
        return $this->belongsTo(PhotoTag::class, 'tag', 'slug');
    }

    /**
     * Etiqueta visible; si la etiqueta se eliminó del panel se muestra el slug guardado.
     */
    public function tagLabel(): ?string
    {
        if ($this->tag === null) {
            return null;
        }

        return $this->photoTag?->label() ?? '#'.$this->tag;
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
