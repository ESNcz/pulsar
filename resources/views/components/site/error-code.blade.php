{{-- Big error code in ESN dark blue (text uses only ESN VIM colours), over the five-colour stripe. --}}
@props(['code'])

<div {{ $attributes }}>
    <p class="font-display text-display font-bold text-primary" aria-hidden="true">{{ $code }}</p>
    <span class="esn-stripe mt-2 block w-24 rounded-full" aria-hidden="true"></span>
</div>
