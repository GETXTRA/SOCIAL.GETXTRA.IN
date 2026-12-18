<?php

namespace App\Services\Publishing;

use App\Models\Media;
use App\Models\SocialAccount;
use Illuminate\Support\Collection;

/**
 * What each platform's API accepts, checked before a post is saved so
 * problems show up in the composer instead of at publish time.
 */
class PostRules
{
    public const IG_CAPTION_MAX = 2200;

    public const IG_HASHTAGS_MAX = 30;

    public const FB_TEXT_MAX = 63206;

    public const MAX_ITEMS = 10;

    /**
     * @param  Collection<int, Media>  $media
     * @param  Collection<int, SocialAccount>  $accounts
     * @return list<string> human-readable problems (empty = valid)
     */
    public function check(string $kind, ?string $caption, Collection $media, Collection $accounts, ?string $link = null): array
    {
        $errors = [];
        $caption = (string) $caption;
        $videos = $media->filter->isVideo()->count();
        $count = $media->count();
        $platforms = $accounts->pluck('platform')->unique();

        if ($count > self::MAX_ITEMS) {
            $errors[] = __('Add at most :max photos or videos.', ['max' => self::MAX_ITEMS]);
        }

        if ($kind === 'reel' && ($count !== 1 || $videos !== 1)) {
            $errors[] = __('A Reel needs exactly one video.');
        }

        if ($kind === 'story' && $count !== 1) {
            $errors[] = __('A Story needs exactly one photo or video.');
        }

        if ($kind === 'post' && $count === 0 && trim($caption) === '' && ! $link) {
            $errors[] = __('Write something or add a photo or video.');
        }

        if ($platforms->contains('instagram')) {
            if ($count === 0) {
                $errors[] = __('Instagram posts need at least one photo or video.');
            }
            if ($link) {
                $errors[] = __('Instagram does not support link posts. Put the link in the caption or remove Instagram.');
            }
            if (mb_strlen($caption) > self::IG_CAPTION_MAX) {
                $errors[] = __('Instagram captions can be at most :max characters.', ['max' => self::IG_CAPTION_MAX]);
            }
            if (preg_match_all('/#[\p{L}\p{N}_]+/u', $caption) > self::IG_HASHTAGS_MAX) {
                $errors[] = __('Instagram allows at most :max hashtags.', ['max' => self::IG_HASHTAGS_MAX]);
            }
        }

        if ($platforms->contains('facebook')) {
            if ($kind === 'post' && $videos > 0 && $count > 1) {
                $errors[] = __('Facebook posts can have several photos or one video, not both.');
            }
            if (mb_strlen($caption) > self::FB_TEXT_MAX) {
                $errors[] = __('The text is too long for Facebook.');
            }
            if ($link && $count > 0) {
                $errors[] = __('Facebook link posts cannot also have photos or videos.');
            }
        }

        return $errors;
    }
}
