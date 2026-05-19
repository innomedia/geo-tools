<?php

namespace Innomedia\RobotsTxt\Providers;

use Innomedia\RobotsTxt\Interfaces\DisallowSourceInterface;
use SilverStripe\CMS\Model\SiteTree;
use SilverStripe\Core\Config\Configurable;

class ShowInSearchDisallowProvider implements DisallowSourceInterface
{
    use Configurable;

    public function getDisallowedPaths(): array
    {
        $paths = [];
        $pages = SiteTree::get()->filter('ShowInSearch', false);

        foreach ($pages as $page) {
            $link = $page->Link();
            if ($link && $link !== '/') {
                $paths[] = $link;
            }
        }

        return $paths;
    }
}
