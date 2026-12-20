<?php

namespace App\Models;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Activity as SpatieActivity;

/**
 * One entry of the activity log (Settings → Activity log).
 *
 * Pulsar's admin is not a database record, so instead of the package's causer columns every entry keeps
 * `properties.by` (the username, or "system" for the scheduler and CLI). `properties.subject_name` keeps the
 * subject's name, which stays readable after the subject is deleted. Long values (page content, SEO text) are
 * replaced by a short note, so saving a page doesn't copy the whole page into the log.
 */
class Activity extends SpatieActivity
{
    public const MAX_VALUE_LENGTH = 300;

    protected static function booted(): void
    {
        static::creating(function (self $activity): void {
            $properties = $activity->properties ?? collect();

            $activity->properties = $properties
                ->put('by', $properties->get('by', self::actor()))
                ->put('subject_name', $properties->get('subject_name', self::nameOf($activity->subject)));

            if ($activity->attribute_changes instanceof Collection) {
                $activity->attribute_changes = $activity->attribute_changes->map(
                    fn (mixed $values): mixed => is_array($values) ? array_map(self::shorten(...), $values) : $values,
                );
            }
        });
    }

    public function by(): string
    {
        return (string) $this->getProperty('by', 'system');
    }

    public function subjectName(): ?string
    {
        return $this->getProperty('subject_name');
    }

    private static function actor(): string
    {
        $user = Auth::guard('pulsar')->user();

        return $user !== null ? (string) $user->getAuthIdentifier() : 'system';
    }

    private static function nameOf(mixed $subject): ?string
    {
        if (! is_object($subject) || ! method_exists($subject, 'getAttribute')) {
            return null;
        }

        foreach (['title', 'name', 'key'] as $attribute) {
            $value = $subject->getAttribute($attribute);

            if (is_string($value) && $value !== '') {
                return Str::limit($value, 120);
            }
        }

        return null;
    }

    private static function shorten(mixed $value): mixed
    {
        $text = is_scalar($value) || $value === null ? $value : json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        if (is_string($text) && mb_strlen($text) > self::MAX_VALUE_LENGTH) {
            return '['.number_format(mb_strlen($text)).' characters]';
        }

        return $value;
    }
}
