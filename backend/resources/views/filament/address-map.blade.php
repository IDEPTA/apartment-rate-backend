@php
    $address = $getRecord()->full_address;
    $query = rawurlencode($address);
@endphp

<x-filament::section heading="На карте">
    <iframe
        title="Расположение по адресу {{ $address }}"
        src="https://maps.google.com/maps?q={{ $query }}&amp;hl=ru&amp;z=17&amp;output=embed"
        width="100%"
        height="320"
        loading="lazy"
        referrerpolicy="no-referrer"
    ></iframe>
    <x-filament::link href="https://www.google.com/maps/search/?api=1&amp;query={{ $query }}" target="_blank" rel="noopener noreferrer">
        Открыть адрес в Google Картах
    </x-filament::link>
</x-filament::section>
