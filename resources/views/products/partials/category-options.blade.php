@foreach ($categories as $category)
    <option value="{{ $category->id }}"
            {{ (string) request('category') === (string) $category->id ? 'selected' : '' }}>
        {{ str_repeat('— ', $depth ?? 0) }}{{ $category->name }}
    </option>

    @if ($category->childrenRecursive->isNotEmpty())
        @include('products.partials.category-options', [
            'categories' => $category->childrenRecursive,
            'depth' => ($depth ?? 0) + 1,
        ])
    @endif
@endforeach
