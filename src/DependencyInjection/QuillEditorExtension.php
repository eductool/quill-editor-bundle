<?php

namespace Eductool\QuillEditorBundle\DependencyInjection;

use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Extension\PrependExtensionInterface;
use Symfony\Component\DependencyInjection\Loader\PhpFileLoader;

class QuillEditorExtension extends Extension implements PrependExtensionInterface
{
    public function load(array $configs, ContainerBuilder $container): void
    {
        $configuration = new Configuration();
        $config = $this->processConfiguration($configuration, $configs);

        $assets = $this->buildAssetsConfig($config['cdn']);

        $container->setParameter('quill_editor.default_options', $config['default_options']);
        $container->setParameter('quill_editor.include_cdn', $config['include_cdn']);
        $container->setParameter('quill_editor.assets', $assets);

        $loader = new PhpFileLoader($container, new FileLocator(__DIR__ . '/../../Resources/config'));
        $loader->load('services.php');
    }

    public function prepend(ContainerBuilder $container): void
    {
        if (!$container->hasExtension('twig')) {
            return;
        }

        $container->prependExtensionConfig('twig', [
            'paths' => [
                __DIR__ . '/../../Resources/views' => 'QuillEditor',
            ],
            'form_themes' => ['@QuillEditor/Form/quill_editor_theme.html.twig'],
        ]);
    }

    /**
     * @param array{version: string, base_url: string, script: string|null, stylesheets: array{snow: string|null, bubble: string|null}} $cdn
     * @return array{
     *     version: string,
     *     script: string,
     *     stylesheets: array<string, string>,
     *     local_script: string
     * }
     */
    private function buildAssetsConfig(array $cdn): array
    {
        $version = $cdn['version'];
        $baseUrl = str_replace('%version%', $version, $cdn['base_url']);

        $script = $cdn['script'] ?? sprintf('%s/quill.min.js', $baseUrl);
        $stylesheets = [
            'snow' => $cdn['stylesheets']['snow'] ?? sprintf('%s/quill.snow.css', $baseUrl),
            'bubble' => $cdn['stylesheets']['bubble'] ?? sprintf('%s/quill.bubble.css', $baseUrl),
        ];

        return [
            'version' => $version,
            'script' => $script,
            'stylesheets' => $stylesheets,
            'local_script' => 'bundles/quilleditor/quill-editor.js',
        ];
    }
}
