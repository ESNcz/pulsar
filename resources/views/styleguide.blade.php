{{-- UI kit of the visitor site (StyleguideController, local only). Sample content; see docs/design-system.md. --}}
@php
    $placeholder = fn (string $from, string $to): string => 'data:image/svg+xml,'.rawurlencode(
        '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 800 500"><defs><linearGradient id="g" x1="0" y1="0" x2="1" y2="1">'
        .'<stop offset="0" stop-color="'.$from.'"/><stop offset="1" stop-color="'.$to.'"/></linearGradient></defs>'
        .'<rect width="800" height="500" fill="url(#g)"/><circle cx="620" cy="140" r="90" fill="#fff" opacity=".18"/>'
        .'<circle cx="180" cy="420" r="160" fill="#fff" opacity=".12"/></svg>'
    );
    $neutrals = [
        ['black', '#000000', 'Text, headings'],
        ['muted', '#4a5060', 'Secondary text, captions'],
        ['line', '#e2e6ee', 'Borders, dividers'],
        ['surface-muted', '#f3f6fa', 'Alternate sections, footer'],
        ['surface', '#ffffff', 'Page background, text on dark fills'],
    ];
    $grade = fn (float $ratio): string => $ratio >= 7 ? 'AAA' : ($ratio >= 4.5 ? 'AA' : 'Fail');
@endphp

<x-site.layout title="Styleguide" :menu="$menu" :organisation="$organisation">
    <x-site.hero title="ESN Czech Republic" :image="$placeholder('#00aeef', '#2e3192')">
        Your Erasmus experience starts here. Events, trips, ESNcard discounts and a buddy for your first weeks in the Czech Republic.
        <x-slot:actions>
            <x-site.button tone="inverse" href="#">Upcoming events</x-site.button>
            <x-site.button variant="text" tone="inverse" arrow href="#">About us</x-site.button>
        </x-slot:actions>
    </x-site.hero>

    <div class="site-container space-y-24 pt-16">
        <section>
            <x-site.section-heading eyebrow="Design system" title="Colours" />
            <p class="mb-8 max-w-3xl text-muted">
                The five ESN colours from the Visual Identity Manual, unchanged. Every text needs at least 4.5:1 contrast
                (WCAG AA), whatever its size. Each card is labelled in the text colour that passes on it: white only on
                dark blue; magenta, cyan, green and orange take black. Text itself uses only ESN colours – black, white
                and dark blue; the other four are fills and accents, never text (below 4.5:1 on white).
            </p>
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
                @foreach ($colours as $colour)
                    <div class="overflow-hidden rounded-md border border-line">
                        <div @class(['flex h-32 flex-col justify-between p-4', 'text-surface' => $colour['on'] === 'white', 'text-black' => $colour['on'] === 'black']) style="background: {{ $colour['fill'] }}">
                            <span class="font-display text-h4 font-semibold">{{ $colour['name'] }}</span>
                            <span class="font-display text-h3 font-semibold">{{ number_format($colour[$colour['on']], 2) }}:1</span>
                        </div>
                        <dl class="space-y-1 p-4 text-small">
                            <div class="flex justify-between"><dt class="text-muted">Fill</dt><dd class="font-mono">{{ $colour['fill'] }}</dd></div>
                            <div class="flex justify-between"><dt class="text-muted">White text</dt><dd><strong>{{ number_format($colour['white'], 2) }}</strong> · {{ $grade($colour['white']) }}</dd></div>
                            <div class="flex justify-between"><dt class="text-muted">Black text</dt><dd><strong>{{ number_format($colour['black'], 2) }}</strong> · {{ $grade($colour['black']) }}</dd></div>
                        </dl>
                    </div>
                @endforeach
            </div>
            <div class="mt-6 grid grid-cols-2 gap-4 sm:grid-cols-5">
                @foreach ($neutrals as [$token, $hex, $use])
                    <div>
                        <div class="h-16 rounded-md border border-line" style="background: {{ $hex }}"></div>
                        <p class="mt-2 text-small font-bold">{{ $token }} <span class="font-mono font-normal text-muted">{{ $hex }}</span></p>
                        <p class="text-small text-muted">{{ $use }}</p>
                    </div>
                @endforeach
            </div>
            <div class="esn-stripe mt-8 rounded-full"></div>
        </section>

        <section>
            <x-site.section-heading eyebrow="Design system" title="Typography" color="magenta" />
            <div class="grid gap-10 lg:grid-cols-[1fr_2fr]">
                <div class="space-y-3 text-muted">
                    <p><strong class="text-black">Headings:</strong> Kelson Sans (ESN display font). Until its files are added, Oswald – the manual's approved replacement.</p>
                    <p><strong class="text-black">Text:</strong> Lato (ESN content font), 16px on a 24px line, at most ~75 characters per line.</p>
                    <p><strong class="text-black">Sizes:</strong> 1rem = 16px; every size and line height is a multiple of 0.25rem (4px). Headings drop one or two steps on phones.</p>
                    <p>Both are self-hosted at build time, with Czech characters (latin-ext).</p>
                </div>
                <div class="space-y-5">
                    <p class="font-display text-display font-bold">Display 56 · Erasmus</p>
                    <h1 class="font-display text-h1 font-semibold">Heading 1 · 48 · Welcome to Czechia</h1>
                    <h2 class="font-display text-h2 font-semibold">Heading 2 · 36 · Upcoming events</h2>
                    <h3 class="font-display text-h3 font-semibold">Heading 3 · 28 · Buddy programme</h3>
                    <h4 class="font-display text-h4 font-semibold">Heading 4 · 20 · Příliš žluťoučký kůň</h4>
                    <h5 class="font-display text-h5 font-semibold">Heading 5 · 18 · Opening hours</h5>
                    <p class="text-lead text-muted">Lead 20 · Your Erasmus is about to start, and you can't help but get more and more excited.</p>
                    <p>Body 16 · ESN is a non-profit student organisation. Our mission is to represent international students, thus provide opportunities for cultural understanding and self-development under the principle of Students Helping Students.</p>
                    <p class="eyebrow text-primary">Eyebrow 12 · For incoming students</p>
                    <p class="text-small text-muted">Small 14 · card meta, small print</p>
                    <p class="text-caption text-muted">Caption 12 · footer bottom line</p>
                </div>
            </div>
        </section>

        <section>
            <x-site.section-heading eyebrow="UI kit" title="Buttons and badges" color="green" />
            <p class="mb-6 max-w-3xl text-muted">One size for all buttons: 48px tall, 16px bold text. Solid for the main action, outline for secondary ones, text for "see all" links. Inverse tone on dark blue and dark photos.</p>
            <div class="grid gap-4 lg:grid-cols-2">
                <div class="flex flex-wrap items-center gap-4 rounded-md border border-line p-6">
                    <x-site.button>Join us</x-site.button>
                    <x-site.button variant="outline">All events</x-site.button>
                    <x-site.button variant="text" arrow href="#">See all updates</x-site.button>
                    <x-site.button disabled>Sold out</x-site.button>
                </div>
                <div class="flex flex-wrap items-center gap-4 rounded-md bg-esn-dark-blue p-6">
                    <x-site.button tone="inverse">Join us</x-site.button>
                    <x-site.button variant="outline" tone="inverse">All events</x-site.button>
                    <x-site.button variant="text" tone="inverse" arrow href="#">See all updates</x-site.button>
                </div>
            </div>
            <div class="mt-6 flex flex-wrap gap-2">
                <x-site.badge color="cyan">Party</x-site.badge>
                <x-site.badge color="magenta">Culture</x-site.badge>
                <x-site.badge color="green">Trip</x-site.badge>
                <x-site.badge color="orange">Sport</x-site.badge>
                <x-site.badge color="dark-blue">ESNcard</x-site.badge>
                <x-site.badge>News</x-site.badge>
            </div>
        </section>

        <section>
            <div class="grid gap-12 md:grid-cols-2">
                <div>
                    <x-site.section-heading eyebrow="Your Erasmus adventure in Czechia" title="For incoming students" color="cyan" />
                    <p class="text-muted">Section heading with an eyebrow and a colour bar; pick one ESN colour per section.</p>
                </div>
                <div>
                    <x-site.section-heading eyebrow="Erasmus without leaving home" title="For local friends" color="magenta" />
                    <p class="text-muted">Text colour uses the darker shade; the bar uses the brand fill.</p>
                </div>
            </div>
        </section>

        <section>
            <x-site.section-heading eyebrow="UI kit" title="Cards" color="orange" />
            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                <x-site.card title="Welcome week" href="#" :image="$placeholder('#00aeef', '#7ac143')" meta="12 Feb · Main square">
                    <x-slot:badge><x-site.badge color="cyan">Party</x-site.badge></x-slot:badge>
                    Meet the other students and the ESN team on the first evening.
                </x-site.card>
                <x-site.card title="Trip to Český Krumlov" href="#" :image="$placeholder('#ec008c', '#f47b20')" meta="2 Mar · Bus station" link-label="Sign up">
                    <x-slot:badge><x-site.badge color="green">Trip</x-site.badge></x-slot:badge>
                    A day in one of the most beautiful towns of Bohemia.
                </x-site.card>
                <x-site.card title="New ESNcard discounts" href="#" :image="$placeholder('#2e3192', '#00aeef')" meta="News · 20 Jan">
                    Ten new partners across Czechia give discounts with your ESNcard.
                </x-site.card>
                <x-site.card title="Partner without link" :image="$placeholder('#7ac143', '#2e3192')">
                    A card without a link has no hover state and no "Read more".
                </x-site.card>
            </div>
        </section>

        <section>
            <x-site.section-heading eyebrow="UI kit" title="Error pages" color="magenta" />
            <p class="mb-6 max-w-3xl text-muted">4xx pages keep the site's header and footer. 5xx pages (and maintenance during updates) are a standalone page with inline styles, so they show even when the database or the built assets are broken.</p>
            <div class="flex flex-wrap gap-4">
                @foreach ([404, 403, 419, 429, 410, 500, 503, 502] as $code)
                    <x-site.button variant="outline" :href="route('styleguide.error', $code)">{{ $code }}</x-site.button>
                @endforeach
            </div>
        </section>

        <section>
            <x-site.section-heading eyebrow="UI kit" title="Rich text" />
            <div class="prose-site">
                <p>Text from the editor gets <a href="#">links with an ESN cyan underline</a>, <strong>bold</strong> and <em>italic</em>.</p>
                <h3>Before you arrive</h3>
                <ul>
                    <li>Get your ESNcard in the office.</li>
                    <li>Join the buddy programme
                        <ul><li>Nested items after "indent".</li></ul>
                    </li>
                </ul>
                <ol>
                    <li>Register at the university.</li>
                    <li>Open a bank account.</li>
                </ol>
                <blockquote>Students helping students.</blockquote>
                <table>
                    <thead><tr><th>Day</th><th>Office hours</th></tr></thead>
                    <tbody><tr><td>Monday</td><td>10:00–14:00</td></tr><tr><td>Thursday</td><td>14:00–18:00</td></tr></tbody>
                </table>
            </div>
        </section>
    </div>
</x-site.layout>
