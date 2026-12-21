{{--
    Site footer, generated from the organisation data (Settings → Organisation): logo, name and address, email,
    the ESN network (ESN International, the national organisation, ESNcard) and social links. Empty parts are left out.
    @var array $organisation see App\View\Composers\SiteComposer::organisation()
--}}
@props(['organisation'])

<footer class="mt-24 bg-surface-muted text-base">
    <div class="site-container grid gap-10 py-14 sm:grid-cols-2 lg:grid-cols-[1.3fr_1fr_1fr_1fr]">
        <div>
            <a href="{{ url('/') }}" class="inline-block rounded-sm" aria-label="{{ $organisation['name'] }} – home">
                <x-site.logo :organisation="$organisation" class="h-16" />
            </a>
        </div>

        <div>
            <h2 class="eyebrow mb-4 text-muted">Contact</h2>
            <p class="font-bold">{{ $organisation['name'] }}</p>
            @if ($organisation['address'] !== [])
                <address class="mt-1 not-italic text-muted">
                    @foreach ($organisation['address'] as $line)
                        {{ $line }}<br>
                    @endforeach
                </address>
            @endif
            @if ($organisation['email'])
                <a href="mailto:{{ $organisation['email'] }}" class="mt-3 inline-block font-bold text-primary underline decoration-esn-cyan decoration-2 underline-offset-4 hover:decoration-primary">{{ $organisation['email'] }}</a>
            @endif
            @if ($organisation['map_url'])
                <a href="{{ $organisation['map_url'] }}" class="mt-1 block text-muted underline underline-offset-4 hover:text-black" target="_blank" rel="noopener">Show on map</a>
            @endif
        </div>

        <div>
            <h2 class="eyebrow mb-4 text-muted">ESN network</h2>
            <ul class="space-y-2">
                @foreach ($organisation['network'] as $link)
                    <li><a href="{{ $link['url'] }}" class="text-black hover:text-primary hover:underline hover:underline-offset-4" target="_blank" rel="noopener">{{ $link['label'] }}</a></li>
                @endforeach
            </ul>
        </div>

        @if ($organisation['social'] !== [])
            <div>
                <h2 class="eyebrow mb-4 text-muted">Follow us</h2>
                <ul class="space-y-2">
                    @foreach ($organisation['social'] as $link)
                        <li><a href="{{ $link['url'] }}" class="text-black hover:text-primary hover:underline hover:underline-offset-4" target="_blank" rel="noopener me">{{ $link['label'] }}</a></li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>

    <div class="border-t border-line">
        <div class="site-container flex flex-col gap-1 py-4 text-caption text-muted sm:flex-row sm:items-center sm:justify-between">
            <p>Erasmus Student Network</p>
            <p>
                Powered by <a href="https://github.com/ESNcz/pulsar" class="underline underline-offset-4 hover:text-black" rel="noopener">Pulsar</a>
                · <a href="{{ url('/admin') }}" class="underline underline-offset-4 hover:text-black" rel="nofollow">Log in</a>
            </p>
        </div>
    </div>

    <div class="esn-stripe"></div>
</footer>
