@if ($locationAlert->latitude !== null && $locationAlert->longitude !== null && is_finite((float) $locationAlert->latitude) && is_finite((float) $locationAlert->longitude) && abs($locationAlert->latitude) <= 90 && abs($locationAlert->longitude) <= 180)
    @if ($locationAlert->location_source === 'current')
        <p class="mt-2 text-xs tn-location-confirmed">Current device location recorded{{ $locationAlert->accuracy_meters === null || $locationAlert->accuracy_meters > 75 ? ' · approximate — check the pin if possible' : '' }}</p>
    @elseif ($locationAlert->location_source === 'last_known')
        <p class="mt-2 text-xs tn-location-cached">Last known device location recorded · check the pin if possible.</p>
    @elseif ($locationAlert->location_source === 'manual')
        <p class="mt-2 text-xs tn-location-confirmed">Reporter-selected pin recorded.</p>
    @endif
@endif
