<?php

namespace App\Http\Controllers;

use App\Actions\GetPublicSeo;
use App\Actions\GetPublicSiteData;
use Inertia\Inertia;
use Inertia\Response;

class ContactController extends Controller
{
    public function __invoke(GetPublicSiteData $siteData, GetPublicSeo $seo): Response
    {
        $site = $siteData->handle();

        return Inertia::render('public/contact', [
            'site' => $site,
            'seo' => $seo->handle('Liên hệ — '.$site['company_name'], 'Liên hệ '.$site['company_name'].' để được tư vấn tour du lịch và lên kế hoạch cho chuyến đi của bạn.', 'contact'),
        ]);
    }
}
