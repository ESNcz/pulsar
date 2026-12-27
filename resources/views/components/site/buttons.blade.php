{{--
    The links of a Buttons or Banner block as buttons, without a wrapper. Other sites open in a new tab.
    Props: buttons (list of label, url, type), tone (see x-site.button).
--}}
@props(['buttons', 'tone' => 'default'])

@foreach ($buttons as $button)
    @php($external = preg_match('#^https?://#i', $button['url']) === 1)
    <x-site.button
        :href="$button['url']"
        :variant="$button['type']"
        :tone="$tone"
        :arrow="$button['type'] === 'solid'"
        :target="$external ? '_blank' : null"
        :rel="$external ? 'noopener' : null"
    >{{ $button['label'] }}</x-site.button>
@endforeach
