@props([
    'name',
    'value' => null,
])

@php
    $formattedValue = $value instanceof \Carbon\CarbonInterface ? $value->format('H:i') : $value;
@endphp

<x-form.input type="time" :name="$name" :value="$formattedValue" {{ $attributes }} />
