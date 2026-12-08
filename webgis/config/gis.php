<?php

return [
    'jwt_secret' => env('JWT_SECRET_KEY', 'ct617_webgis_cantho_interbank_jwt_secret_2026_secure_key'),
    'jwt_ttl_hours' => (int) env('JWT_TTL_HOURS', 24),

    'geocoding' => [
        'provider' => env('GIS_GEOCODING_PROVIDER', 'nominatim'), // nominatim | mapbox
        'nominatim_endpoint' => env('GIS_NOMINATIM_ENDPOINT', 'https://nominatim.openstreetmap.org'),
        'mapbox_token' => env('MAPBOX_ACCESS_TOKEN', ''),
    ],

    'routing' => [
        'provider' => env('GIS_ROUTING_PROVIDER', 'valhalla'), // valhalla | osrm | mapbox
        'valhalla_endpoint' => env('GIS_VALHALLA_ENDPOINT', 'https://valhalla1.openstreetmap.de/route'),
        'osrm_endpoint' => env('GIS_OSRM_ENDPOINT', 'https://router.project-osrm.org'),
        'mapbox_token' => env('MAPBOX_ACCESS_TOKEN', ''),
        'default_language' => 'vi',
    ],

    'cantho_center' => [
        'lat' => 10.0338520,
        'lng' => 105.7858210,
        'zoom' => 11,
        'bounds' => [
            'min_lat' => 9.2000000,
            'max_lat' => 10.4000000,
            'min_lng' => 105.2000000,
            'max_lng' => 106.3500000,
        ],
    ],
];
