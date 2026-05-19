<?php

namespace Innomedia\RobotsTxt\Providers;

use Innomedia\RobotsTxt\Interfaces\SitemapResolverInterface;
use SilverStripe\Control\Director;
use SilverStripe\Core\Config\Configurable;

class WillrSitemapResolver implements SitemapResolverInterface
{
    use Configurable;

    public function getSitemapUrl(): ?string
    {
        if (!class_exists('Wilr\GoogleSitemaps\Control\GoogleSitemapController')) {
            return null;
        }

        // Default path for Wilr sitemap is sitemap.xml
        return Director::absoluteURL('sitemap.xml');
    }
}
