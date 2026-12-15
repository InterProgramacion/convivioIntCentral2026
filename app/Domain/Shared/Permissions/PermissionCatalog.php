<?php

namespace App\Domain\Shared\Permissions;

/**
 * Catálogo de permisos (convención entidad.acción) y matriz de roles inicial.
 */
final class PermissionCatalog
{
    public const string PHOTOS_VIEW = 'photos.view';

    public const string PHOTOS_MODERATE = 'photos.moderate';

    public const string PHOTOS_DELETE = 'photos.delete';

    public const string TAGS_MANAGE = 'tags.manage';

    public const string ROLE_ADMIN = 'Administrador';

    public const string ROLE_MODERATOR = 'Moderador';

    /**
     * @return list<string>
     */
    public static function all(): array
    {
        return [self::PHOTOS_VIEW, self::PHOTOS_MODERATE, self::PHOTOS_DELETE, self::TAGS_MANAGE];
    }

    /**
     * @return array<string, list<string>>
     */
    public static function roles(): array
    {
        return [
            self::ROLE_ADMIN => self::all(),
            self::ROLE_MODERATOR => [self::PHOTOS_VIEW, self::PHOTOS_MODERATE],
        ];
    }
}
