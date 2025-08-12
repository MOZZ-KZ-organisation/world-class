@if($dataTypeContent->news_images && $dataTypeContent->news_images->count())
    @foreach($dataTypeContent->news_images as $image)
        <img src="{{ Voyager::image($image->image) }}" style="width:100px">
    @endforeach
@else
    Нет изображений
@endif
