<?php

namespace Innomedia\RobotsTxt\Providers;

use Innomedia\RobotsTxt\Interfaces\DisallowSourceInterface;
use SilverStripe\CMS\Model\SiteTree;
use SilverStripe\Core\Config\Configurable;

class WillrSitemapDisallowProvider implements DisallowSourceInterface
{
    use Configurable;

    public function getDisallowedPaths(): array
    {
        if (!class_exists(SiteTree::class) || !SiteTree::has_extension('Wilr\GoogleSitemaps\Extensions\GoogleSitemapsSiteTreeExtension')) {
            return [];
        }

        $paths = [];
        // Wilr sitemap uses Priority = -1 to exclude from sitemap often, 
        // but let's check for the actual 'ExcludeFromSitemap' field if it exists.
        // Actually, looking at wilr/silverstripe-googlesitemaps, it adds 'Priority' and 'UpdateFrequency'.
        // Some versions might have different fields. 
        // A common way to exclude is setting Priority to -1.
        
        $pages = SiteTree::get()->filter('Priority', -1);
        foreach ($pages as $page) {
            $link = $page->Link();
            if ($link && $link !== '/') {
                $paths[] = $link;
            }
        }

        return $paths;
    }
}
