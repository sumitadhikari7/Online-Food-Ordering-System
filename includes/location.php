<?php

function storefront_location($conn)
{
    try {
        return $conn->query('SELECT address, latitude, longitude FROM storefront_location WHERE id = 1')->fetch_assoc();
    } catch (mysqli_sql_exception $error) {
        if ($error->getCode() !== 1146) {
            throw $error;
        }
        return null;
    }
}

function storefront_map_urls($location)
{
    $latitude = (float)($location['latitude'] ?? 27.7172);
    $longitude = (float)($location['longitude'] ?? 85.3240);
    $offset = $location ? 0.007 : 0.045;
    $bounds = [
        max(-180, $longitude - $offset), max(-85, $latitude - $offset),
        min(180, $longitude + $offset), min(85, $latitude + $offset),
    ];
    $query = ['bbox' => implode(',', $bounds), 'layer' => 'mapnik'];
    $link = 'https://www.openstreetmap.org/';
    if ($location) {
        $query['marker'] = $latitude . ',' . $longitude;
        $link .= '?' . http_build_query(['mlat' => $latitude, 'mlon' => $longitude]);
    }
    return ['embed' => 'https://www.openstreetmap.org/export/embed.html?' . http_build_query($query),
            'link' => $link . '#map=' . ($location ? '16' : '13') . '/' . $latitude . '/' . $longitude];
}
