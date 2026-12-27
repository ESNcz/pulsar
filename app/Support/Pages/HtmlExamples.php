<?php

namespace App\Support\Pages;

use App\Models\Media;
use Illuminate\Support\Facades\Storage;

/**
 * Ready-made examples for the Custom HTML block, shown live with their code at /styleguide/custom-html. Editors copy
 * them, so they use only what works in the block, text in ESN colours and widths that fit phones.
 */
class HtmlExamples
{
    /**
     * @param  bool  $withPhoto  Adds the example with a photo of the media library. Only for admins: the photo may not be
     *                           on any public page yet.
     * @return list<array{title: string, text: string, html: string, css: ?string}>
     */
    public static function all(bool $withPhoto = false): array
    {
        $photo = $withPhoto ? self::photo() : null;

        return [
            [
                'title' => 'Text without CSS',
                'text' => 'Headings, lists, links, tables and quotes look like rich text by themselves.',
                'html' => <<<'HTML'
                    <h3>Office hours</h3>
                    <p>Come and see us or <a href="/contact">write to us</a>.</p>
                    <ul>
                      <li>Monday 10:00–12:00</li>
                      <li>Wednesday 14:00–16:00</li>
                    </ul>
                    HTML,
                'css' => null,
            ],
            [
                'title' => 'Info box',
                'text' => 'A coloured box for something important.',
                'html' => <<<'HTML'
                    <div class="notice">
                      <p><strong>Registration ends on Friday.</strong></p>
                      <p>Bring your ESNcard and a passport photo.</p>
                    </div>
                    HTML,
                'css' => <<<'CSS'
                    .notice {
                      padding: 1.25rem 1.5rem;
                      background: var(--color-esn-orange-tint);
                      border-left: 6px solid var(--color-esn-orange);
                      border-radius: var(--radius-md);
                    }
                    CSS,
            ],
            [
                'title' => 'Columns',
                'text' => 'Boxes next to each other. auto-fit puts them below each other when there is no room, e.g. on phones.',
                'html' => <<<'HTML'
                    <div class="steps">
                      <div class="step">
                        <h3>1. Apply</h3>
                        <p>Fill in the form before you arrive.</p>
                      </div>
                      <div class="step">
                        <h3>2. Meet</h3>
                        <p>We find you a buddy from your faculty.</p>
                      </div>
                      <div class="step">
                        <h3>3. Enjoy</h3>
                        <p>Explore the Czech Republic together.</p>
                      </div>
                    </div>
                    HTML,
                'css' => <<<'CSS'
                    .steps {
                      display: grid;
                      grid-template-columns: repeat(auto-fit, minmax(15rem, 1fr));
                      gap: 1.5rem;
                    }
                    .step {
                      padding: 1.5rem;
                      background: var(--color-esn-cyan-tint);
                      border-top: 4px solid var(--color-esn-cyan);
                      border-radius: var(--radius-md);
                    }
                    .step h3 {
                      margin: 0 0 0.5rem;
                      color: var(--color-primary);
                    }
                    CSS,
            ],
            [
                'title' => 'Price table',
                'text' => 'A table with a dark blue heading and striped rows. Wide tables scroll sideways on phones.',
                'html' => <<<'HTML'
                    <table class="prices">
                      <tr><th>Trip</th><th>With ESNcard</th><th>Without</th></tr>
                      <tr><td>Český Krumlov</td><td>600 CZK</td><td>750 CZK</td></tr>
                      <tr><td>Moravian wine cellars</td><td>900 CZK</td><td>1 100 CZK</td></tr>
                      <tr><td>Bohemian Switzerland</td><td>550 CZK</td><td>700 CZK</td></tr>
                    </table>
                    HTML,
                'css' => <<<'CSS'
                    .prices th {
                      background: var(--color-primary);
                      color: white;
                    }
                    .prices tr:nth-child(odd) td {
                      background: var(--color-surface-muted);
                    }
                    CSS,
            ],
            [
                'title' => 'Questions that open on click',
                'text' => 'The <details> element works without JavaScript.',
                'html' => <<<'HTML'
                    <details>
                      <summary>What is an ESNcard?</summary>
                      <p>The membership card of the Erasmus Student Network, with discounts all over Europe.</p>
                    </details>
                    <details>
                      <summary>How do I get a buddy?</summary>
                      <p>Fill in the form before you arrive.</p>
                    </details>
                    HTML,
                'css' => <<<'CSS'
                    details {
                      margin: 0;
                      padding: 1rem 0;
                      border-bottom: 1px solid var(--color-line);
                    }
                    summary {
                      font-weight: bold;
                      color: var(--color-primary);
                    }
                    details p {
                      margin-top: 0.5rem;
                    }
                    CSS,
            ],
            [
                'title' => 'Programme',
                'text' => 'Times on the left, what happens on the right, joined by a line.',
                'html' => <<<'HTML'
                    <ol class="programme">
                      <li><strong>9:00</strong> Meeting at the main station</li>
                      <li><strong>11:30</strong> Guided tour of the castle</li>
                      <li><strong>13:00</strong> Lunch together</li>
                      <li><strong>18:00</strong> Train back</li>
                    </ol>
                    HTML,
                'css' => <<<'CSS'
                    .programme {
                      list-style: none;
                      padding: 0;
                      border-left: 3px solid var(--color-esn-magenta);
                    }
                    .programme li {
                      display: flex;
                      gap: 1rem;
                      margin: 0;
                      padding: 0.5rem 1.25rem;
                    }
                    .programme strong {
                      flex: 0 0 3.5rem;
                      color: var(--color-primary);
                    }
                    CSS,
            ],
            [
                'title' => 'Big numbers',
                'text' => 'The heading font of the site, large.',
                'html' => <<<'HTML'
                    <div class="numbers">
                      <p><strong>45</strong> countries</p>
                      <p><strong>500+</strong> sections</p>
                      <p><strong>1989</strong> founded</p>
                    </div>
                    HTML,
                'css' => <<<'CSS'
                    .numbers {
                      display: flex;
                      flex-wrap: wrap;
                      gap: 1rem 4rem;
                    }
                    .numbers p {
                      margin: 0;
                    }
                    .numbers strong {
                      display: block;
                      color: var(--color-primary);
                      font-family: var(--font-display);
                      font-size: 3.5rem;
                      line-height: 1.2;
                    }
                    CSS,
            ],
            [
                'title' => 'Links as cards',
                'text' => 'The whole card is a link and lifts a little under the mouse.',
                'html' => <<<'HTML'
                    <div class="cards">
                      <a href="/buddy"><strong>Buddy programme</strong> Meet a local student</a>
                      <a href="/trips"><strong>Trips</strong> See the Czech Republic</a>
                      <a href="/esncard"><strong>ESNcard</strong> Discounts all over Europe</a>
                    </div>
                    HTML,
                'css' => <<<'CSS'
                    .cards {
                      display: grid;
                      grid-template-columns: repeat(auto-fit, minmax(14rem, 1fr));
                      gap: 1.5rem;
                    }
                    .cards a {
                      padding: 1.5rem;
                      border-radius: var(--radius-md);
                      box-shadow: var(--shadow-card);
                      color: black;
                      font-weight: normal;
                      text-decoration: none;
                      transition: translate 0.2s, box-shadow 0.2s;
                    }
                    .cards a:hover {
                      translate: 0 -4px;
                      box-shadow: var(--shadow-card-hover);
                    }
                    .cards strong {
                      display: block;
                      color: var(--color-primary);
                      font-size: 1.25rem;
                    }
                    CSS,
            ],
            ...($photo === null ? [] : [$photo]),
        ];
    }

    /**
     * With a photo of this site, so the copied code works; left out while the media library has none.
     *
     * @return array{title: string, text: string, html: string, css: string}|null
     */
    private static function photo(): ?array
    {
        $photo = Media::query()->where('disk', 'public')->whereIn('ext', ['webp', 'jpg', 'jpeg', 'png'])->where('width', '>=', 1000)->oldest('id')->first();

        if ($photo === null) {
            return null;
        }

        $address = str_replace(['(', ')', "'", ' '], ['%28', '%29', '%27', '%20'], Storage::disk('public')->url($photo->path));

        return [
            'title' => 'Text on a photo',
            'text' => 'The address of the photo is copied from the media library. White text needs a dark blue background to stay readable.',
            'html' => <<<'HTML'
                <div class="photo">
                  <p>Join us!</p>
                </div>
                HTML,
            'css' => <<<CSS
                .photo {
                  display: flex;
                  align-items: end;
                  min-height: 20rem;
                  background: url({$address}) center / cover;
                  border-radius: var(--radius-md);
                }
                .photo p {
                  margin: 1rem;
                  padding: 0.5rem 1rem;
                  background: var(--color-primary);
                  color: white;
                  font-family: var(--font-display);
                  font-size: 1.75rem;
                }
                CSS,
        ];
    }
}
