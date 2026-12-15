<?php

namespace App\Domain\Photos\Actions;

use App\Domain\Photos\Enums\PhotoStatus;
use App\Domain\Photos\Enums\ReactionType;
use App\Domain\Photos\Models\Photo;
use Illuminate\Contracts\Session\Session;

/**
 * Reacción anónima a una foto publicada. Cada visitante (sesión) cuenta una vez por
 * tipo de reacción; volver a tocar la quita.
 *
 * @return array<string, int> contadores actualizados
 */
class ReactToPhoto
{
    private const string SESSION_KEY = 'photo_reactions';

    /**
     * @return array{reacted: bool, reactions: array<string, int>}
     */
    public function handle(Photo $photo, ReactionType $type, Session $session): array
    {
        if ($photo->status !== PhotoStatus::Published) {
            return ['reacted' => false, 'reactions' => $photo->reactionCounts()];
        }

        $key = $photo->id.':'.$type->value;

        /** @var list<string> $given */
        $given = $session->get(self::SESSION_KEY, []);
        $alreadyGiven = in_array($key, $given, true);

        if ($alreadyGiven) {
            Photo::whereKey($photo->id)->where($type->column(), '>', 0)->decrement($type->column());
            $given = array_values(array_diff($given, [$key]));
        } else {
            Photo::whereKey($photo->id)->increment($type->column());
            $given[] = $key;
        }

        $session->put(self::SESSION_KEY, $given);

        return ['reacted' => ! $alreadyGiven, 'reactions' => $photo->refresh()->reactionCounts()];
    }

    /**
     * @return list<string> claves "photoId:tipo" que esta sesión ya marcó
     */
    public static function givenBy(Session $session): array
    {
        /** @var list<string> $given */
        $given = $session->get(self::SESSION_KEY, []);

        return $given;
    }
}
