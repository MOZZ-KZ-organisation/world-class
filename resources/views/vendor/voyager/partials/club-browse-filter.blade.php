{{-- Фильтр по клубу для списка. НЕ использует встроенный поиск Voyager
     (он вёл себя непредсказуемо в зависимости от типа поля club_id) —
     вместо этого простой свой GET-параметр admin_club=ID, который прямо
     во вьюхе browse.blade.php отфильтровывает уже полученную коллекцию
     $dataTypeContent. Просто, предсказуемо, не зависит от настроек
     конкретного поля в Voyager. --}}
<div class="form-group" style="max-width:280px;">
    <label>Клуб</label>
    <select class="form-control" onchange="
        var url = new URL(window.location.href);
        if (this.value) {
            url.searchParams.set('admin_club', this.value);
        } else {
            url.searchParams.delete('admin_club');
        }
        window.location.href = url.toString();
    ">
        <option value="">Все клубы</option>
        @foreach(\App\Models\Club::orderBy('name')->get() as $filterClub)
            <option value="{{ $filterClub->id }}" @if((string) request('admin_club') === (string) $filterClub->id) selected @endif>
                {{ $filterClub->name }}
            </option>
        @endforeach
    </select>
</div>