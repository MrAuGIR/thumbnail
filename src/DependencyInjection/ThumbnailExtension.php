<?php

namespace MrAuGir\Thumbnail\DependencyInjection;

use MrAuGir\Thumbnail\Converter\Converter;
use MrAuGir\Thumbnail\Converter\ConverterChain;
use MrAuGir\Thumbnail\DependencyInjection\Factory\ConverterChainDefinitionFactory;
use MrAuGir\Thumbnail\DependencyInjection\Factory\ConverterDefinitionFactory;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Loader\YamlFileLoader;

class ThumbnailExtension extends Extension
{
    /**
     * @inheritDoc
     * @throws \Exception
     */
    public function load(array $configs, ContainerBuilder $container) : void
    {
        $configuration = new Configuration();
        $config = $this->processConfiguration($configuration, $configs);

        $container->setParameter('thumbnail.allowed_hosts', $config['allowed_hosts']);
        $container->setParameter('thumbnail.fetch_timeout', $config['fetch_timeout']);
        $container->setParameter('thumbnail.max_file_size', $config['max_file_size']);
        $container->setParameter('thumbnail.process_timeout', $config['process_timeout']);

        // Presentation-layer fallback settings consumed by ServeThumbnailController (NF2).
        $container->setParameter('thumbnail.placeholder', $config['placeholder']);
        $container->setParameter('thumbnail.fallback', $config['fallback']);
        $container->setParameter('thumbnail.cache_control', $config['cache_control']);
        // An empty key disables signing (ServeUrlSigner accepts every request).
        $container->setParameter('thumbnail.signing_secret', $config['sign_urls'] ? (string) $config['secret'] : '');

        $loader = new YamlFileLoader($container, new FileLocator(__DIR__.'/../Resources/config'));
        $loader->load('services.yaml');

        // Twig is an optional dependency: the extension extends Twig's AbstractExtension, so it
        // can only be registered when Twig is actually installed.
        if (class_exists(\Twig\Extension\AbstractExtension::class)) {
            $loader->load('services_twig.yaml');
        }

        $this->createConvertersService($config['converters'], $container);

        $this->createConverterChainService($config['chains'], $container);
    }

    /**
     * @param array $converters
     * @param ContainerBuilder $container
     * @return void
     */
    private function createConvertersService(array $converters, ContainerBuilder $container) : void
    {
        $converterFactory = new ConverterDefinitionFactory();
        foreach ($converters as $id => $conf) {
            // create a converter definition
            $definition = $converterFactory->createDefinition($id,$conf);
            // Index the tag by the short id so the resolver's ServiceLocator can fetch it in O(1).
            $definition->addTag("mraugir.thumbnail.converter", ['key' => $id]);
            // Only a namespaced service id is exposed (no raw "$id" service) to avoid
            // colliding with services of the host application.
            $alias =  sprintf('thumbnail.converter.%s', $id);
            $container->setDefinition($alias,$definition);
            $container->registerAliasForArgument($alias, Converter::class, $id)->setPublic(false);
        }
    }

    /**
     * @param array $chains
     * @param ContainerBuilder $container
     * @return void
     */
    private function createConverterChainService(array $chains, ContainerBuilder $container) : void
    {
        $converterChainFactory = new ConverterChainDefinitionFactory();

        foreach ($chains as $id => $chain) {
            // create a converterChain definition
            $definition = $converterChainFactory->createDefinition($id, $chain);
            $definition->addTag("mraugir.thumbnail.chain", ['key' => $id]);
            $alias = sprintf("thumbnail.chain.%s",$id);
            $container->setDefinition($alias,$definition);
            $container->registerAliasForArgument($alias, ConverterChain::class,$id)->setPublic(false);
        }
    }
}