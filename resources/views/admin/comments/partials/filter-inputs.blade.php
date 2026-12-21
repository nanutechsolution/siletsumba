@foreach (($hiddenFilters ?? []) as $filterName => $filterValue)
    <input type="hidden" name="{{ $filterName }}" value="{{ $filterValue }}">
@endforeach
