@props([
    'name',
    'value' => null,
])

@php
    $formattedValue = $value instanceof \Carbon\CarbonInterface ? $value->format('Y-m-d\TH:i') : $value;
@endphp

<x-form.input type="datetime-local" :name="$name" :value="$formattedValue" {{ $attributes }} />
