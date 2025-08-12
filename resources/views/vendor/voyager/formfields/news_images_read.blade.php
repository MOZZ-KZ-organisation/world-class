@if($dataTypeContent->{$row->field} && $dataTypeContent->{$row->field}->count())
    <div style="display: flex; flex-wrap: wrap; gap: 10px;">
        @foreach($dataTypeContent->{$row->field} as $image)
            <img src="{{ Voyager::image($image->path) }}"
                 alt="News image"
                 style="max-width: 150px; height: auto; border: 1px solid #ddd; padding: 3px; background: #fff;">
        @endforeach
    </div>
@else
    <p>Нет изображений</p>
@endif
