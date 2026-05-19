<?php

namespace Innomedia\RobotsTxt\Interfaces;

interface DisallowSourceInterface
{
    /**
     * @return string[] List of paths to disallow
     */
    public function getDisallowedPaths(): array;
}
