<?php

namespace App\Support;

/**
 * Bundled Unsplash photos (see docs/IMAGE_CREDITS.md). Every image is a WebP
 * stored at the size it is shown, so pages never download more pixels than
 * they display.
 */
class Imagery
{
    public const PROJECT_COVER_COUNT = 8;

    public const AUTH_HERO_COUNT = 4;

    public const STATUS_BANNER = '/images/status-banner.webp';

    public const EMPTY_PROJECTS = '/images/empty-projects.webp';

    /** A cover picked from the pool by project id, so a project keeps its cover. */
    public static function projectCover(int $projectId): array
    {
        $n = (($projectId - 1) % self::PROJECT_COVER_COUNT + self::PROJECT_COVER_COUNT) % self::PROJECT_COVER_COUNT + 1;

        return [
            'thumb' => "/images/projects/cover-{$n}-thumb.webp",
            'banner' => "/images/projects/cover-{$n}-banner.webp",
        ];
    }

    /** The auth hero photo rotates once a day. */
    public static function authHero(): string
    {
        $n = now()->dayOfYear % self::AUTH_HERO_COUNT + 1;

        return "/images/auth/hero-{$n}.webp";
    }
}
