<?php

namespace App\Support\Pages;

/**
 * The CSS of a Custom HTML block. On the website it stands in @scope { … } inside the block, so its rules apply only
 * there (https://developer.mozilla.org/docs/Web/CSS/@scope); browsers without @scope ignore it. CSS that would end that
 * wrapper early is refused in the admin and left out on the website.
 */
class CustomCss
{
    /**
     * Parts in which braces have no meaning: unquoted url(…), comments, strings and escaped characters.
     */
    private const string OPAQUE = <<<'REGEX'
        ~url\(\s*(?!["'\s])[^)]*\)|/\*.*?(?:\*/|$)|"(?:\\.|[^"\\\n])*"|'(?:\\.|[^'\\\n])*'|\\.~is
        REGEX;

    /**
     * What is wrong with it, for the editor; null when it can be used.
     */
    public static function problem(string $css): ?string
    {
        if (stripos($css, '</style') !== false) {
            return 'Enter only the CSS, without <style> tags.';
        }

        $depth = 0;

        foreach (str_split((string) preg_replace(self::OPAQUE, ' ', $css)) as $character) {
            $depth += match ($character) {
                '{' => 1,
                '}' => -1,
                default => 0,
            };

            if ($depth < 0) {
                return 'The CSS has a closing } without an opening {.';
            }
        }

        return $depth > 0 ? 'The CSS has an opening { without a closing }.' : null;
    }

    /**
     * The content of the block's <style>, null when there is nothing to use. Safe to print unescaped.
     */
    public static function scoped(mixed $css): ?string
    {
        if (! is_string($css) || trim($css) === '' || self::problem($css) !== null) {
            return null;
        }

        return "@scope {\n".trim($css)."\n}";
    }
}
