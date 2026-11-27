<?php

namespace Akyos\BuilderBundle;

use Akyos\BuilderBundle\DependencyInjection\BuilderBundleExtension;
use Symfony\Bundle\TwigBundle\DependencyInjection\TwigExtension;
use Symfony\Component\HttpKernel\Bundle\Bundle;

class AkyosBuilderBundle extends Bundle
{
    public function getContainerExtension(): ?\Symfony\Component\DependencyInjection\Extension\ExtensionInterface
    {
        return new BuilderBundleExtension();
    }
}