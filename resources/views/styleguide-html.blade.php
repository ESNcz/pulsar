{{--
    How to use the Custom HTML block: examples as visitors see them, with their code (StyleguideController::customHtml()).
    @var list<array{title: string, text: string, html: string, css: ?string, blocks: array}> $examples
--}}
@php
    // The values are those of resources/css/app.css (checked by PageFrontendTest).
    $variables = [
        'ESN colours' => [
            '--color-primary' => '#2e3192',
            '--color-esn-cyan' => '#00aeef',
            '--color-esn-magenta' => '#ec008c',
            '--color-esn-green' => '#7ac143',
            '--color-esn-orange' => '#f47b20',
        ],
        'Soft backgrounds' => [
            '--color-esn-dark-blue-tint' => '#eaeaf4',
            '--color-esn-cyan-tint' => '#e5f6fd',
            '--color-esn-magenta-tint' => '#fde5f3',
            '--color-esn-green-tint' => '#eef7e6',
            '--color-esn-orange-tint' => '#fef0e6',
            '--color-surface-muted' => '#f3f6fa',
        ],
        'Black, white and lines' => [
            '--color-black' => '#000000',
            '--color-surface' => '#ffffff',
            '--color-line' => '#e2e6ee',
        ],
    ];
    $fonts = [
        ['name' => 'Oswald', 'use' => 'Headings, big numbers', 'css' => 'font-family: var(--font-display);', 'weights' => [500, 600, 700], 'sample' => 'Welcome to Czechia'],
        ['name' => 'Lato', 'use' => 'All other text, used automatically', 'css' => 'font-family: var(--font-sans);', 'weights' => [400, 700, 900], 'sample' => 'Příliš žluťoučký kůň'],
    ];
    $sizes = [
        '--text-h2' => ['Heading 2', '36 px, phones 28 px'],
        '--text-h3' => ['Heading 3', '28 px, phones 24 px'],
        '--text-h4' => ['Heading 4', '20 px'],
        '--text-lead' => ['Introduction', '20 px, phones 18 px'],
        '--text-body' => ['Normal text', '16 px'],
        '--text-small' => ['Small print', '14 px'],
    ];
@endphp

<x-site.layout title="Custom HTML examples">
    <x-site.page-title title="Custom HTML examples" />
    <div class="site-container space-y-16 pt-6 pb-12 md:pb-16">
        <div>
            <p class="max-w-3xl text-lead">
                Copy the HTML and the CSS of an example into the two fields of a “Custom HTML” block, then change the texts,
                links and colours.
            </p>
            <nav aria-label="Examples" class="mt-6 flex flex-wrap gap-x-6 gap-y-2">
                @foreach ($examples as $example)
                    <a class="font-bold text-primary underline decoration-esn-cyan decoration-2 underline-offset-4" href="#{{ Str::slug($example['title']) }}">{{ $example['title'] }}</a>
                @endforeach
                <a class="font-bold text-primary underline decoration-esn-cyan decoration-2 underline-offset-4" href="#rules">What works and what does not</a>
            </nav>
        </div>

        @foreach ($examples as $example)
            <section id="{{ Str::slug($example['title']) }}">
                <h2 class="font-display text-h3 font-semibold">{{ $example['title'] }}</h2>
                <p class="mt-2 mb-6 max-w-3xl text-muted">{{ $example['text'] }}</p>
                <div class="rounded-md border border-line py-8">
                    @foreach ($example['blocks'] as $block)
                        @include('blocks.html', $block['data'])
                    @endforeach
                </div>
                <div class="mt-4 grid items-start gap-4 lg:grid-cols-2">
                    @foreach (['HTML' => $example['html'], 'CSS' => $example['css']] as $language => $code)
                        @if ($code)
                            <div class="min-w-0 rounded-md bg-surface-muted" data-code>
                                <div class="flex min-h-11 items-center justify-between border-b border-line pl-4">
                                    <span class="text-small font-bold">{{ $language }}</span>
                                    <button type="button" class="h-11 px-4 text-small font-bold text-primary hover:underline" aria-label="Copy the {{ $language }} of {{ $example['title'] }}" data-copy hidden>Copy</button>
                                </div>
                                <pre class="max-h-96 overflow-auto p-4 font-mono text-small" tabindex="0"><code>{{ $code }}</code></pre>
                            </div>
                        @endif
                    @endforeach
                </div>
            </section>
        @endforeach

        <section id="rules">
            <h2 class="font-display text-h3 font-semibold">What works and what does not</h2>
            <div class="mt-6 grid gap-8 lg:grid-cols-2">
                <div class="prose-site">
                    <h3>Works</h3>
                    <ul>
                        <li>Text, links, lists, tables, images, <code>&lt;details&gt;</code>, <code>&lt;div&gt;</code> and <code>&lt;section&gt;</code> with your own <code>class</code> names or <code>style</code>.</li>
                        <li>Nearly all CSS: grid, flexbox, <code>:hover</code>, animations, <code>@media</code>.</li>
                        <li>The CSS changes only its own block, never the rest of the page. <code>:scope</code> is the block itself.</li>
                        <li>Images and SVG files from the media library: open the file there and click “Copy URL”.</li>
                    </ul>
                </div>
                <div class="prose-site">
                    <h3>Is removed on the website</h3>
                    <ul>
                        <li>Scripts and attributes such as <code>onclick</code></li>
                        <li>Embeds (<code>&lt;iframe&gt;</code>): link to the video, map or form instead</li>
                        <li>Form fields, <code>&lt;svg&gt;</code> drawings in the HTML, and <code>id</code></li>
                        <li><code>&lt;style&gt;</code> in the HTML: CSS has its own field</li>
                    </ul>
                    <p>Tailwind classes are not reliable: only those the website itself uses exist, and that changes with updates.</p>
                </div>
            </div>

            <h3 class="mt-12 font-display text-h4 font-semibold">Colours and fonts of the site</h3>
            <p class="mt-2 max-w-3xl text-muted">
                Use them in the CSS as <code class="font-mono text-small text-black">var(--color-primary)</code>. Text is only
                black, dark blue (<code class="font-mono text-small text-black">--color-primary</code>) or, on dark blue, white.
            </p>
            @foreach ($variables as $group => $names)
                <h4 class="mt-6 font-bold">{{ $group }}</h4>
                <ul class="mt-2 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($names as $name => $hex)
                        <li class="flex items-center gap-3 font-mono text-small">
                            <span class="size-12 shrink-0 rounded-sm border border-line" style="background: var({{ $name }})"></span>
                            <span class="min-w-0 wrap-anywhere">{{ $name }}<br><span class="text-muted">{{ $hex }}</span></span>
                        </li>
                    @endforeach
                </ul>
            @endforeach

            <h4 class="mt-8 font-bold">Fonts</h4>
            <div class="mt-2 grid gap-4 lg:grid-cols-2">
                @foreach ($fonts as $font)
                    <div class="rounded-md border border-line p-6">
                        <p><strong>{{ $font['name'] }}</strong> <span class="text-muted">– {{ $font['use'] }}</span></p>
                        <p class="mt-1"><code class="font-mono text-small">{{ $font['css'] }}</code></p>
                        <ul class="mt-4 space-y-3">
                            @foreach ($font['weights'] as $weight)
                                <li>
                                    <span class="block text-h3" style="{{ $font['css'] }} font-weight: {{ $weight }}">{{ $font['sample'] }}</span>
                                    <code class="font-mono text-small text-muted">font-weight: {{ $weight }};</code>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </div>

            <h4 class="mt-8 font-bold">Text sizes</h4>
            <p class="mt-1 max-w-3xl text-muted">The big ones get smaller on phones automatically.</p>
            <ul class="mt-2 divide-y divide-line">
                @foreach ($sizes as $name => [$sample, $pixels])
                    <li class="grid items-baseline gap-x-6 gap-y-1 py-3 sm:grid-cols-2">
                        <span @class(['font-display font-semibold' => str_starts_with($name, '--text-h')]) style="font-size: var({{ $name }}); line-height: 1.3">{{ $sample }}</span>
                        <span class="text-small text-muted"><code class="font-mono text-black">font-size: var({{ $name }});</code> {{ $pixels }}</span>
                    </li>
                @endforeach
            </ul>

            <h4 class="mt-8 font-bold">Corners and shadows</h4>
            <ul class="mt-2 space-y-2">
                <li><code class="font-mono text-small">--radius-sm</code>, <code class="font-mono text-small">--radius-md</code>, <code class="font-mono text-small">--radius-lg</code>: rounded corners</li>
                <li><code class="font-mono text-small">--shadow-card</code>, <code class="font-mono text-small">--shadow-card-hover</code>: shadows</li>
            </ul>

            <h3 class="mt-12 font-display text-h4 font-semibold">Phones</h3>
            <p class="mt-2 max-w-3xl">
                Most visitors come with a phone. Check the preview in a narrow window; rules only for small screens go into
                <code class="font-mono text-small">@media (width &lt; 48rem) { … }</code>.
            </p>
        </section>
    </div>

    {{-- Here and not in app.js: visitors never need it. Browsers offer the clipboard only over HTTPS and on localhost. --}}
    <script>
        if (navigator.clipboard) {
            document.querySelectorAll('[data-copy]').forEach((button) => {
                button.hidden = false;
                button.addEventListener('click', async () => {
                    await navigator.clipboard.writeText(button.closest('[data-code]').querySelector('code').textContent);
                    button.textContent = 'Copied';
                    setTimeout(() => (button.textContent = 'Copy'), 2000);
                });
            });
        }
    </script>
</x-site.layout>
