<?php

namespace Innomedia\RobotsTxt\Builders;

use Innomedia\RobotsTxt\Interfaces\SitemapResolverInterface;
use SilverStripe\Core\Config\Configurable;
use SilverStripe\Core\Injector\Injectable;
use SilverStripe\Core\Injector\Injector;
use SilverStripe\SiteConfig\SiteConfig;

class LlmsTxtBuilder
{
    use Injectable;
    use Configurable;

    public function build(): string
    {
        $config = SiteConfig::current_site_config();
        $lines = [];

        // 0. Title
        $lines[] = sprintf('# %s', $config->Title);
        $lines[] = '';

        // 1. Site Description as a quote
        if ($config->LlmsSiteDescription) {
            $description = $config->LlmsSiteDescription;
            // Add > to each line if it's multiline
            $descriptionLines = explode("\n", $description);
            foreach ($descriptionLines as $descLine) {
                $lines[] = sprintf('> %s', trim($descLine));
            }
            $lines[] = '';
        }

        // 2. Chapters
        $summaries = json_decode($config->LlmsPageSummaries ?? '[]', true);
        if (!is_array($summaries)) {
            $summaries = [];
        }

        foreach ($config->LlmsChapters() as $chapter) {
            $lines[] = sprintf('## %s', $chapter->Title);

            foreach ($chapter->Pages() as $page) {
                $summary = $summaries[$page->ID] ?? '';
                $title = $page->MenuTitle ?: $page->Title;
                // Remove formatting tags like [b], [/b], [i], etc.
                $title = preg_replace('/\[\/?[a-zA-Z*]+\]/', '', (string) $title);
                $lines[] = sprintf('- [%s](%s)%s', $title, $page->AbsoluteLink(), $summary ? ' → ' . $summary : '');
            }
            $lines[] = '';
        }

        // 3. Sitemap
        $sitemapUrl = $this->getSitemapUrl();
        if ($sitemapUrl) {
            $lines[] = sprintf('sitemap: %s', $sitemapUrl);
        }

        // 4. Contact Info
        if ($config->LlmsContactInfo) {
            $lines[] = '';
            $lines[] = $config->LlmsContactInfo;
        }

        // 5. Last updated
        $lines[] = 'last_updated: ' . date('Y-m-d');

        return trim(implode("\n", $lines));
    }

    protected function getSitemapUrl(): ?string
    {
        $resolverClass = RobotsTxtBuilder::config()->get('sitemap_resolver');
        if ($resolverClass) {
            /** @var SitemapResolverInterface $resolver */
            $resolver = Injector::inst()->get($resolverClass);
            return $resolver->getSitemapUrl();
        }

        return null;
    }
}
