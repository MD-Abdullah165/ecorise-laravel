@props(['value'])

<span class="status status-{{ $value }}">{{ Str::headline($value) }}</span>
