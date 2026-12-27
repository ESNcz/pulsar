{{--
    "Add a block" button and modal (like Strapi's component picker): block types in
    collapsible categories, as cards (icon, name, a few words; more on hover and keyboard focus). The modal opens in
    the browser; picking a card calls the Builder's addBlock action and closes it.

    @var array<string, list<class-string>> $categories
    @var string $builderKey
--}}
@php($modalId = 'block-picker-'.md5($builderKey))

<x-filament::modal
    :id="$modalId"
    width="3xl"
    heading="Add a block"
    description="Pick a block type. It is added at the end of the page; drag it to move it."
>
    <x-slot name="trigger">
        <x-filament::button color="gray" size="sm" :icon="\Filament\Support\Icons\Heroicon::Plus">
            Add a block
        </x-filament::button>
    </x-slot>

    <div class="flex flex-col gap-2">
        @foreach ($categories as $category => $classes)
            <section x-data="{ expanded: true }" class="flex flex-col">
                <button
                    type="button"
                    x-on:click="expanded = ! expanded"
                    x-bind:aria-expanded="expanded"
                    class="flex items-center justify-between gap-2 rounded-lg py-2 text-xs font-semibold tracking-wide text-gray-500 uppercase hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200"
                >
                    <span>{{ $category }} <span class="font-normal normal-case">({{ count($classes) }})</span></span>
                    <x-filament::icon
                        :icon="\Filament\Support\Icons\Heroicon::ChevronDown"
                        class="size-4 transition-transform"
                        x-bind:class="! expanded && '-rotate-90'"
                    />
                </button>

                <div x-show="expanded" class="grid grid-cols-1 gap-3 pt-1 pb-3 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($classes as $class)
                        <button
                            type="button"
                            x-on:click="$dispatch('close-modal', { id: @js($modalId) }); $wire.mountAction('addBlock', @js(['block' => $class::NAME]), @js(['schemaComponent' => $builderKey]))"
                            x-tooltip="{ content: @js($class::DETAILS), theme: $store.theme, delay: [300, 0], touch: false }"
                            aria-description="{{ $class::DETAILS }}"
                            class="group flex items-start gap-3 rounded-xl bg-white p-4 text-start ring-1 ring-gray-950/10 hover:ring-2 hover:ring-primary-500 focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:outline-none dark:bg-gray-900 dark:ring-white/10"
                        >
                            <span class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-primary-50 text-primary-600 group-hover:bg-primary-100 dark:bg-primary-500/10 dark:text-primary-400">
                                <x-filament::icon :icon="$class::ICON" class="size-5" />
                            </span>

                            <span class="min-w-0">
                                <span class="block text-sm font-medium text-gray-950 dark:text-white">{{ $class::LABEL }}</span>
                                <span class="mt-0.5 block text-xs text-gray-500 dark:text-gray-400">{{ $class::DESCRIPTION }}</span>
                            </span>
                        </button>
                    @endforeach
                </div>
            </section>
        @endforeach
    </div>
</x-filament::modal>
