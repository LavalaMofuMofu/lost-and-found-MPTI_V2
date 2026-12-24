@props(['value'])
<span class="chip tone-{{ App\Support\Status::tone($value) }}">{{ App\Support\Status::label($value) }}</span>
