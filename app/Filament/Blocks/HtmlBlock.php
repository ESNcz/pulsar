<?php

namespace App\Filament\Blocks;

use App\Filament\Forms\Info;
use App\Support\Pages\CustomCss;
use App\Support\Pages\PageBlocks;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\CodeEditor;
use Filament\Forms\Components\CodeEditor\Enums\Language;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;

/**
 * An editor's own HTML with CSS that applies only inside the block; no JavaScript, embeds or forms.
 * Stored as typed: {type: "html", data: {html, css}}, cleaned when shown.
 */
class HtmlBlock
{
    public const string NAME = 'html';

    public const string LABEL = 'Custom HTML';

    public const string DESCRIPTION = 'Your own HTML and CSS';

    public const string DETAILS = 'For people who know HTML: your own elements with their own CSS, which applies only to this block. No JavaScript, embeds or forms.';

    public const Heroicon ICON = Heroicon::CodeBracket;

    public const int MAX_LENGTH = 50000;

    public static function make(): Block
    {
        return Block::make(self::NAME)
            ->label(fn (?array $state): string => self::LABEL.(filled($preview = RichTextBlock::preview($state, 'html')) ? ' · '.$preview : ''))
            ->icon(self::ICON)
            ->schema([
                CodeEditor::make('html')
                    ->label('HTML')
                    ->language(Language::Html)
                    ->wrap()
                    ->rule('max:'.self::MAX_LENGTH)
                    ->live(onBlur: true)
                    ->afterLabel(Info::make('Starts with the look of rich text; change it with classes of your own and the CSS below. Scripts, embeds (iframe), forms, inline SVG and ids are removed on the website. Images: open the file in the media library and click "Copy URL".'))
                    ->hintAction(
                        Action::make('examples')
                            ->label('Examples')
                            ->icon(Heroicon::OutlinedLightBulb)
                            ->url(fn (): string => route('styleguide.html'), shouldOpenInNewTab: true),
                    )
                    ->helperText(fn (mixed $state): ?string => self::removedElements($state)),
                CodeEditor::make('css')
                    ->label('CSS')
                    ->language(Language::Css)
                    ->wrap()
                    ->rule('max:'.self::MAX_LENGTH)
                    ->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                        if (is_string($value) && ($problem = CustomCss::problem($value)) !== null) {
                            $fail($problem);
                        }
                    })
                    ->afterLabel(Info::make('Optional, without <style> tags. Applies only inside this block. Colours of the site: var(--color-primary) and others, see Examples.')),
            ]);
    }

    /**
     * Elements the website leaves out, so they do not vanish without a word.
     */
    private static function removedElements(mixed $html): ?string
    {
        if (! is_string($html) || trim($html) === '') {
            return null;
        }

        $removed = array_diff(self::elements($html), self::elements(PageBlocks::html($html)));

        return $removed === [] ? null : 'Not shown on the website: '
            .collect($removed)->map(fn (string $name): string => "<{$name}>")->join(', ', ' and ')
            .(in_array('style', $removed, true) ? '. CSS belongs in the field below.' : '.');
    }

    /**
     * @return list<string>
     */
    private static function elements(string $html): array
    {
        preg_match_all('/<([a-z][a-z0-9-]*)/i', (string) preg_replace('/<!--.*?-->/s', '', $html), $matches);

        return array_values(array_unique(array_map(Str::lower(...), $matches[1])));
    }
}
