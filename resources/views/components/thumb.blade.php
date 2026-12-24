@props(['item', 'class' => 'h-16 w-16 rounded-2xl'])
@if ($url = $item->photoUrl())
    <img src="{{ $url }}" alt="Foto {{ $item->title }}" loading="lazy" class="{{ $class }} shrink-0 bg-mist object-cover">
@else
    <span class="{{ $class }} hatch grid shrink-0 place-items-center text-faint"><x-icon name="box"/></span>
@endif
