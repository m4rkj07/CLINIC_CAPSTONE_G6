<div>
    @props([
    'name',
    'label' => null,
    'options' => [],
    'placeholder' => null,
    'required' => false,
    'value' => null
])

<div>
    @if($label)
        <label for="{{ $name }}" class="block text-sm font-medium text-gray-700 mb-1">
            {{ $label }} 
            @if($required)
                <span class="text-red-500">*</span>
            @endif
        </label>
    @endif

    <select 
        name="{{ $name }}" 
        id="{{ $name }}" 
        {{ $required ? 'required' : '' }}
        {{ $attributes->merge(['class' => 'w-full border border-gray-300 rounded-lg px-4 py-2 bg-white text-gray-900 focus:ring focus:ring-blue-200 focus:border-blue-500']) }}
    >
        @if($placeholder)
            <option value="">{{ $placeholder }}</option>
        @endif

        @foreach($options as $optValue => $optLabel)
            <option value="{{ $optValue }}" {{ (string)$optValue === (string)old($name, $value) ? 'selected' : '' }}>
                {{ $optLabel }}
            </option>
        @endforeach
    </select>
</div>

</div>