@props(['key', 'label', 'right' => false])
@php
    $active = request('sort') === $key;
    $dir = $active && request('dir') !== 'desc' ? 'desc' : 'asc';
    $url = request()->fullUrlWithQuery(['sort' => $key, 'dir' => $dir, 'page' => null, 'export' => null]);
@endphp
<th {{ $attributes->class(['text-right' => $right]) }} aria-sort="{{ $active ? (request('dir') === 'desc' ? 'descending' : 'ascending') : 'none' }}">
    <a href="{{ $url }}" class="sort-link {{ $active ? 'is-active' : '' }}" title="Sort by {{ strip_tags($label) }}{{ $active ? ' (click to reverse)' : '' }}">{!! $label !!}<span class="sort-arrow">{{ $active ? (request('dir') === 'desc' ? '▼' : '▲') : '↕' }}</span></a>
</th>
