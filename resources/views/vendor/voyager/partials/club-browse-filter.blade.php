{{-- Фильтр по клубу для списка. Переиспользует встроенный поиск Voyager
     (GET ?key=club_id&filter=equals&s=ID) — без изменений в контроллере.
     Ограничение: если одновременно активен обычный текстовый поиск Voyager
     по другому полю, он будет заменён этим фильтром (Voyager поддерживает
     фильтрацию только по одному полю за раз). --}}
<div class="form-group" style="max-width:280px;">
    <label>Клуб</label>
    <select class="form-control" onchange="
        var url = new URL(window.location.href);
        if (this.value) {
            url.searchParams.set('key', 'club_id');
            url.searchParams.set('filter', 'equals');
            url.searchParams.set('s', this.value);
        } else {
            url.searchParams.delete('key');
            url.searchParams.delete('filter');
            url.searchParams.delete('s');
        }
        window.location.href = url.toString();
    ">
        <option value="">Все клубы</option>
        @foreach(\App\Models\Club::orderBy('name')->get() as $filterClub)
            <option value="{{ $filterClub->id }}" @if(request('key') === 'club_id' && (string) request('s') === (string) $filterClub->id) selected @endif>
                {{ $filterClub->name }}
            </option>
        @endforeach
    </select>
</div>
