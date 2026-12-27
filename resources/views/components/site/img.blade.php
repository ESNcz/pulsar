{{--
    An image with smaller versions, so browsers load only the size they need (Media::srcset()). sizes: how wide it is
    shown; without srcset it is a plain image.
--}}
@props(['src', 'srcset' => null, 'sizes' => null])

<img {{ $attributes->merge(['src' => $src, 'srcset' => $srcset ?: null, 'sizes' => $srcset ? ($sizes ?? '100vw') : null]) }}>
