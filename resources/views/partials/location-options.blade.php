<option value="">Pilih lokasi</option>
@foreach ($locations as $group => $list)
    <optgroup label="{{ $group }}">
        @foreach ($list as $l)<option value="{{ $l->id }}" @selected(old($field) == $l->id)>{{ $l->name }}</option>@endforeach
    </optgroup>
@endforeach
