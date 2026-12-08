<?php

namespace App\Actions;

use App\Models\SiteSetting;
use App\Rules\GoogleMapsUrl;
use App\Support\VietnamesePhone;

class GetPublicSiteData
{
    /**
     * @param  array<string, string|null>|null  $settings
     * @return array{
     *     company_name: string,
     *     about_title: string,
     *     company_tagline: string|null,
     *     company_address: string|null,
     *     google_maps_url: string|null,
     *     company_phone: string|null,
     *     company_email: string|null,
     *     zalo_url: string|null,
     *     social_urls: array{
     *         facebook: string|null,
     *         instagram: string|null,
     *         tiktok: string|null,
     *         youtube: string|null
     *     }
     * }
     */
    public function handle(?array $settings = null): array
    {
        $settings ??= SiteSetting::values();

        return [
            'company_name' => $settings['company_name'],
            'about_title' => $settings['about_title'],
            'company_tagline' => $settings['company_tagline'],
            'company_address' => $settings['company_address'],
            'google_maps_url' => GoogleMapsUrl::isValid($settings['google_maps_url'])
                ? $settings['google_maps_url']
                : null,
            'company_phone' => $settings['company_phone'],
            'company_email' => $settings['company_email'],
            'zalo_url' => $this->zaloUrl($settings['zalo_number']),
            'social_urls' => [
                'facebook' => $this->safeExternalUrl($settings['facebook_url']),
                'instagram' => $this->safeExternalUrl($settings['instagram_url']),
                'tiktok' => $this->safeExternalUrl($settings['tiktok_url']),
                'youtube' => $this->safeExternalUrl($settings['youtube_url']),
            ],
        ];
    }

    private function safeExternalUrl(?string $url): ?string
    {
        return $url && filter_var($url, FILTER_VALIDATE_URL)
            && in_array(strtolower((string) parse_url($url, PHP_URL_SCHEME)), ['http', 'https'], true)
            ? $url : null;
    }

    /**
     * Link chat Zalo theo số điện thoại Việt Nam: "0909 123 456" / "+84909123456" → https://zalo.me/0909123456.
     */
    private function zaloUrl(?string $number): ?string
    {
        $normalizedNumber = VietnamesePhone::normalize($number);

        if (! is_string($normalizedNumber) || ! VietnamesePhone::isValid($normalizedNumber)) {
            return null;
        }

        return 'https://zalo.me/'.$normalizedNumber;
    }
}
