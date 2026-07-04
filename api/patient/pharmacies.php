<?php

declare(strict_types=1);



require_once __DIR__ . '/../_bootstrap.php';



$user = api_require_user(['patient']);

$method = $_SERVER['REQUEST_METHOD'];



if ($method !== 'POST') {

    api_error('Method not allowed', 405);

}



$input = api_json_input();

$lat = (float) ($input['lat'] ?? 0);

$lon = (float) ($input['lon'] ?? 0);



if ($lat < -90 || $lat > 90 || $lon < -180 || $lon > 180 || ($lat == 0.0 && $lon == 0.0)) {

    api_error('Valid latitude and longitude are required', 422);

}



$radius = 2000;

$query = '[out:json][timeout:15];'

    . '('

    . 'node["amenity"="pharmacy"](around:' . $radius . ',' . $lat . ',' . $lon . ');'

    . 'way["amenity"="pharmacy"](around:' . $radius . ',' . $lat . ',' . $lon . ');'

    . ');'

    . 'out body center 10;';



$endpoint = 'https://overpass-api.de/api/interpreter';

$elements = [];

$lastError = 'Unable to reach pharmacy lookup service';

$parsedOk = false;



$payload = http_build_query(['data' => $query]);

$responseBody = '';

$httpCode = 0;



if (function_exists('curl_init')) {

    $ch = curl_init($endpoint);

    curl_setopt_array($ch, [

        CURLOPT_POST => true,

        CURLOPT_POSTFIELDS => $payload,

        CURLOPT_RETURNTRANSFER => true,

        CURLOPT_HTTPHEADER => [

            'Content-Type: application/x-www-form-urlencoded',

            'User-Agent: Medi-Connect/1.0 (pharmacy lookup; contact@mediconnect.local)',

        ],

        CURLOPT_TIMEOUT => 20,

        CURLOPT_CONNECTTIMEOUT => 8,

    ]);

    api_curl_apply_ssl_options($ch);

    $responseBody = (string) curl_exec($ch);

    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);

    if ($responseBody === '' && curl_errno($ch)) {

        $lastError = curl_error($ch);

    }

    curl_close($ch);

} else {

    $context = stream_context_create([

        'http' => [

            'method' => 'POST',

            'header' => "Content-Type: application/x-www-form-urlencoded\r\n",

            'content' => $payload,

            'timeout' => 30,

        ],

    ]);

    $responseBody = (string) @file_get_contents($endpoint, false, $context);

    if (isset($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $m)) {

        $httpCode = (int) $m[1];

    }

}



if ($httpCode === 200 && $responseBody !== '') {

    $trimmed = ltrim($responseBody);

    if ($trimmed !== '' && ($trimmed[0] === '{' || $trimmed[0] === '[')) {

        $decoded = json_decode($responseBody, true);

        if (is_array($decoded) && is_array($decoded['elements'] ?? null)) {

            $elements = $decoded['elements'];

            $parsedOk = true;

        } else {

            $lastError = 'Could not parse pharmacy lookup response';

        }

    } else {

        $lastError = 'Pharmacy service returned a non-JSON response';

    }

}



$pharmacies = [];

foreach ($elements as $element) {

    if (!is_array($element)) {

        continue;

    }

    $tags = $element['tags'] ?? [];

    $center = $element['center'] ?? [];

    $plat = (float) ($element['lat'] ?? $center['lat'] ?? 0);

    $plon = (float) ($element['lon'] ?? $center['lon'] ?? 0);

    if ($plat == 0.0 && $plon == 0.0) {

        continue;

    }



    $name = $tags['name'] ?? $tags['name:ar'] ?? $tags['name:en'] ?? 'pharmacy';

    $distanceMeters = pharmacy_haversine_meters($lat, $lon, $plat, $plon);



    $pharmacies[] = [

        'name' => $name,

        'latitude' => $plat,

        'longitude' => $plon,

        'distance_km' => $distanceMeters / 1000,

        'phone' => $tags['phone'] ?? $tags['contact:phone'] ?? null,

        'opening_hours' => $tags['opening_hours'] ?? null,

    ];

}



usort($pharmacies, static fn(array $a, array $b): int => $a['distance_km'] <=> $b['distance_km']);

$pharmacies = array_slice($pharmacies, 0, 5);



if (!$parsedOk) {

    api_error($lastError . ' Check your internet connection and try again.', 502);

}



api_response([

    'success' => true,

    'data' => [

        'pharmacies' => $pharmacies,

        'search_lat' => $lat,

        'search_lon' => $lon,

    ],

]);



function pharmacy_haversine_meters(float $lat1, float $lon1, float $lat2, float $lon2): float

{

    $radius = 6371000.0;

    $dLat = deg2rad($lat2 - $lat1);

    $dLon = deg2rad($lon2 - $lon1);

    $a = sin($dLat / 2) ** 2

        + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) ** 2;

    return $radius * 2 * atan2(sqrt($a), sqrt(1 - $a));

}

