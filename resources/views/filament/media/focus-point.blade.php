{{--
    Picks the focus point of a photo (App\Filament\Resources\Media\Schemas\MediaForm): click the photo, drag, or move
    the marker with the arrow keys. On touch screens only the marker drags, so the page still scrolls.
    State: "x,y" in percent, null = the middle. The previews show how pages cut it.
--}}
@php($url = $getRecord()?->url)

<x-dynamic-component :component="$getFieldWrapperView()" :field="$field">
    <div
        x-data="{
            state: $wire.$entangle(@js($getStatePath())),
            dragging: false,
            get x() { return this.state ? Number(this.state.split(',')[0]) : 50 },
            get y() { return this.state ? Number(this.state.split(',')[1]) : 50 },
            set(x, y) {
                const limit = (value) => Math.round(Math.min(100, Math.max(0, value)))
                this.state = limit(x) + ',' + limit(y)
            },
            start(event) {
                if (event.button !== 0 || (event.pointerType !== 'mouse' && ! this.$refs.marker.contains(event.target))) {
                    return
                }
                this.dragging = true
                event.currentTarget.setPointerCapture(event.pointerId)
                this.pick(event)
            },
            pick(event) {
                const box = this.$refs.photo.getBoundingClientRect()
                this.set(((event.clientX - box.left) / box.width) * 100, ((event.clientY - box.top) / box.height) * 100)
            },
        }"
        class="space-y-3"
    >
        <div
            class="relative mx-auto w-fit cursor-crosshair overflow-hidden rounded-lg"
            {{-- detail is 0 when Enter or Space "clicks" the marker, which has no position --}}
            x-on:click="$event.detail && pick($event)"
            x-on:pointerdown="start($event)"
            x-on:pointermove="dragging && pick($event)"
            x-on:pointerup="dragging = false"
            x-on:pointercancel="dragging = false"
        >
            <img x-ref="photo" src="{{ $url }}" alt="" class="block max-h-[32rem] max-w-full select-none" draggable="false">
            <button
                x-ref="marker"
                type="button"
                class="absolute size-8 cursor-grab touch-none active:cursor-grabbing -translate-x-1/2 -translate-y-1/2 rounded-full border-4 border-white bg-primary-600/60 shadow-lg ring-2 ring-black/50 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-primary-500"
                x-bind:style="{ left: x + '%', top: y + '%' }"
                x-bind:aria-label="'Focus point: ' + x + ' % from the left, ' + y + ' % from the top. Move it with the arrow keys.'"
                x-on:keydown.left.prevent="set(x - 2, y)"
                x-on:keydown.right.prevent="set(x + 2, y)"
                x-on:keydown.up.prevent="set(x, y - 2)"
                x-on:keydown.down.prevent="set(x, y + 2)"
            ></button>
        </div>

        {{-- Portraits are always square; banner shapes are examples, as they follow the visitor's screen. --}}
        <div class="flex flex-wrap items-end gap-3 text-xs text-gray-500 dark:text-gray-400" aria-hidden="true">
            @foreach (['Portrait (square)' => 'aspect-square', 'Banner on a computer' => 'aspect-[3/1]', 'Banner on a phone' => 'aspect-[4/5]'] as $label => $shape)
                <div class="space-y-1">
                    <img src="{{ $url }}" alt="" class="{{ $shape }} h-28 rounded-md object-cover" x-bind:style="{ objectPosition: x + '% ' + y + '%' }">
                    <span class="block">{{ $label }}</span>
                </div>
            @endforeach
        </div>
        <p class="text-xs text-gray-500 dark:text-gray-400">Banners differ by screen size; the chosen spot always stays visible.</p>

        <button type="button" x-show="state" x-cloak x-on:click="state = null" class="text-sm font-medium text-primary-600 underline dark:text-primary-400">
            Back to the middle
        </button>
    </div>
</x-dynamic-component>
