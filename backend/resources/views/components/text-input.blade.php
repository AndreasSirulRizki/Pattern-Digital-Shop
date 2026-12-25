@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'border border-gray-300 bg-white px-3 py-2 rounded-lg focus:border-gray-800 focus:outline-none focus:ring-2 focus:ring-gray-800/10']) }}>
