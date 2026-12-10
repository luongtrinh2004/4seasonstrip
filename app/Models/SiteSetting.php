<?php

namespace App\Models;

use Database\Factories\SiteSettingFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SiteSetting extends Model
{
    /** @use HasFactory<SiteSettingFactory> */
    use HasFactory;

    /**
     * @var array<string, string|null>
     */
    public const DEFAULTS = [
        'company_name' => '4SEASONS TRIPS',
        'company_tagline' => 'Hành trình đẳng cấp',
        'company_address' => null,
        'google_maps_url' => null,
        'company_phone' => null,
        'company_email' => null,
        'zalo_number' => null,
        'facebook_url' => null,
        'instagram_url' => null,
        'tiktok_url' => null,
        'youtube_url' => null,
        'hero_title' => 'Đi xa hơn, trở về với những câu chuyện đáng nhớ.',
        'hero_subtitle' => 'Khách sạn chọn lọc, dịch vụ tận tâm và kỳ nghỉ được chuẩn bị chu đáo cho bạn.',
        'about_title' => 'Những hành trình được thiết kế bằng cả trái tim',
        'about_description' => 'Chúng tôi giúp bạn tận hưởng kỳ nghỉ trọn vẹn, từ khâu chọn khách sạn cho tới từng chi tiết nhỏ trong suốt hành trình.',
        'home_packages_title' => 'Khách sạn nổi bật',
        'home_packages_subtitle' => 'Khám phá những trải nghiệm tuyệt vời nhất mà chúng tôi đã chuẩn bị cho chuyến đi tiếp theo của bạn.',
        'home_testimonials_title' => 'Khách hàng nói về chúng tôi',
        'home_testimonials_subtitle' => 'Cảm nhận thật từ những khách hàng đã tin tưởng đồng hành cùng 4SEASONS TRIPS.',
        'home_cta_title' => 'Sẵn sàng cho chuyến đi tiếp theo?',
        'home_cta_description' => 'Hãy chia sẻ nơi bạn muốn nghỉ dưỡng. Đội ngũ tư vấn của chúng tôi luôn sẵn sàng thiết kế hành trình phù hợp với nhu cầu của bạn.',
        'home_cta_button_text' => 'Tư vấn qua Zalo',
        'seo_default_title' => '4SEASONS TRIPS — Đặt phòng khách sạn, dịch vụ tận tâm',
        'seo_default_description' => 'Khám phá các khách sạn chọn lọc và lên kế hoạch cho chuyến đi đáng nhớ cùng 4SEASONS TRIPS.',
    ];

    protected $fillable = [
        'key',
        'value',
    ];

    /**
     * Get all supported settings with their fallback values.
     *
     * @return array<string, string|null>
     */
    public static function values(): array
    {
        $storedSettings = static::query()
            ->whereIn('key', array_keys(self::DEFAULTS))
            ->pluck('value', 'key')
            ->all();

        return array_replace(self::DEFAULTS, $storedSettings);
    }
}
