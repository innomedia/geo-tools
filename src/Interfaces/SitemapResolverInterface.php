<?php

namespace Innomedia\RobotsTxt\Interfaces;

interface SitemapResolverInterface
{
    /**
     * @return string|null The absolute URL to the sitemap, or null if not available
     */
    public function getSitemapUrl(): ?string;
}
