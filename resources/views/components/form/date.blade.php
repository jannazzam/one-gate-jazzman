@props([
    'name',
    'value' => null,
])

@php
    $formattedValue = $value instanceof \Carbon\CarbonInterface ? $value->format('Y-m-d') : $value;
@endphp

<x-form.input type="date" :name="$name" :value="$formattedValue" {{ $attributes }} />
