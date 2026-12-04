<?php

namespace App\Support\Analytics;

class UserAgent
{
    public static function isBot(string $ua): bool
    {
        return $ua === '' || (bool) preg_match('/bot|crawl|spider|slurp|facebookexternalhit|embedly|quora link|whatsapp|preview|lighthouse|pagespeed|headlesschrome|phantomjs|python-requests|curl|wget|httpclient|monitor|uptime/i', $ua);
    }

    public static function parse(string $ua): array
    {
        $device = preg_match('/iPad|Tablet|Nexus 7|Nexus 10|SM-T|Kindle|Silk/i', $ua) ? 'Tablet'
            : (preg_match('/Mobi|iPhone|Android.+Mobile|Windows Phone/i', $ua) ? 'Mobile' : 'Desktop');
        $browser = match (true) {
            (bool) preg_match('/Edg\//', $ua) => 'Edge',
            (bool) preg_match('/OPR\/|Opera/', $ua) => 'Opera',
            (bool) preg_match('/SamsungBrowser/', $ua) => 'Samsung Internet',
            (bool) preg_match('/Firefox\/|FxiOS/', $ua) => 'Firefox',
            (bool) preg_match('/Chrome\/|CriOS/', $ua) => 'Chrome',
            (bool) preg_match('/Safari\//', $ua) => 'Safari',
            default => 'Other',
        };
        $os = match (true) {
            (bool) preg_match('/Windows NT/', $ua) => 'Windows',
            (bool) preg_match('/iPhone|iPad|iPod/', $ua) => 'iOS',
            (bool) preg_match('/Mac OS X/', $ua) => 'macOS',
            (bool) preg_match('/Android/', $ua) => 'Android',
            (bool) preg_match('/CrOS/', $ua) => 'ChromeOS',
            (bool) preg_match('/Linux/', $ua) => 'Linux',
            default => 'Other',
        };
        return compact('device', 'browser', 'os');
    }
}
