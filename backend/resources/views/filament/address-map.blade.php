@php
    $record = $getRecord();

    if ($useCoordinates ?? false) {
        $latitude = $record?->latitude;
        $longitude = $record?->longitude;
        $hasCoordinates = is_numeric($latitude)
            && is_numeric($longitude)
            && abs((float) $latitude) <= 90
            && abs((float) $longitude) <= 180;

        $query = $hasCoordinates
            ? rawurlencode(sprintf('%F,%F', (float) $latitude, (float) $longitude))
            : null;
        $title = 'Расположение объекта';
        $linkText = 'Открыть объект в Google Картах';
    } else {
        $address = $record->full_address;
        $query = rawurlencode($address);
        $title = 'Расположение по адресу '.$address;
        $linkText = 'Открыть адрес в Google Картах';
    }
@endphp

<x-filament::section heading="На карте">
    @if ($query !== null)
        <iframe
            title="{{ $title }}"
            src="https://maps.google.com/maps?q={{ $query }}&amp;hl=ru&amp;z=17&amp;output=embed"
            width="100%"
            height="320"
            loading="lazy"
            referrerpolicy="no-referrer"
        ></iframe>
        <x-filament::link href="https://www.google.com/maps/search/?api=1&amp;query={{ $query }}" target="_blank" rel="noopener noreferrer">
            {{ $linkText }}
        </x-filament::link>
    @else
        <p>Координаты объекта отсутствуют или некорректны.</p>
    @endif
</x-filament::section>
