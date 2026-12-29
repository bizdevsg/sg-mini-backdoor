<?php

namespace App\Support;

use Throwable;

/**
 * Perkiraan lokasi pengunjung dari IP memakai database GeoLite2 City lokal,
 * jadi IP tidak dikirim ke pihak ketiga. Butuh package geoip2/geoip2 dan file
 * database; kalau salah satunya tidak ada, lokasi dibiarkan kosong.
 */
class VisitorLocation
{
    /**
     * @return array{country: ?string, region: ?string, city: ?string, country_code: ?string, latitude: ?float, longitude: ?float}
     */
    public function resolve(?string $ip): array
    {
        $empty = ['country' => null, 'region' => null, 'city' => null, 'country_code' => null, 'latitude' => null, 'longitude' => null];
        $database = (string) config('brochure.geoip_database');

        if ($ip === null || ! class_exists(\GeoIp2\Database\Reader::class) || ! is_file($database)) {
            return $empty;
        }

        try {
            $record = (new \GeoIp2\Database\Reader($database))->city($ip);
        } catch (Throwable) {
            // IP lokal/privat tidak ada di database; statistik tetap dicatat tanpa lokasi.
            return $empty;
        }

        return [
            'country' => $record->country->name,
            'region' => $record->mostSpecificSubdivision->name,
            'city' => $record->city->name,
            'country_code' => $record->country->isoCode,
            'latitude' => $record->location->latitude,
            'longitude' => $record->location->longitude,
        ];
    }
}
