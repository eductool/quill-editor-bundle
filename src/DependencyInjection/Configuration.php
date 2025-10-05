<?php

namespace Eductool\QuillEditorBundle\DependencyInjection;

use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

class Configuration implements ConfigurationInterface
{
    /**
     * @psalm-suppress MissingReturnType
     */
    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder('quill_editor');
        $rootNode = $treeBuilder->getRootNode();

        $rootNode
            ->children()
                ->booleanNode('include_cdn')
                    ->defaultTrue()
                ->end()
                ->arrayNode('cdn')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->scalarNode('version')->defaultValue('1.3.7')->end()
                        ->scalarNode('base_url')->defaultValue('https://cdn.jsdelivr.net/npm/quill@%version%/dist')->end()
                        ->scalarNode('script')->defaultNull()->end()
                        ->arrayNode('stylesheets')
                            ->addDefaultsIfNotSet()
                            ->children()
                                ->scalarNode('snow')->defaultNull()->end()
                                ->scalarNode('bubble')->defaultNull()->end()
                            ->end()
                        ->end()
                    ->end()
                ->end()
                ->arrayNode('default_options')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->scalarNode('theme')->defaultValue('snow')->end()
                        ->scalarNode('placeholder')->defaultNull()->end()
                        ->booleanNode('read_only')->defaultFalse()->end()
                        ->scalarNode('height')->defaultNull()->end()
                        ->booleanNode('auto_initialize')->defaultTrue()->end()
                        ->arrayNode('modules')
                            ->beforeNormalization()->ifNull()->then(static fn () => [])->end()
                            ->variablePrototype()->end()
                            ->defaultValue(['toolbar' => self::getDefaultToolbarLayout()])
                        ->end()
                    ->end()
                ->end()
            ->end();

        return $treeBuilder;
    }

    /**
     * @return array<int, array<int|string, mixed>>
     */
    private static function getDefaultToolbarLayout(): array
    {
        return [
            ['bold', 'italic', 'underline', 'strike'],
            ['blockquote', 'code-block'],
            [['header' => 1], ['header' => 2]],
            [['list' => 'ordered'], ['list' => 'bullet']],
            [['script' => 'sub'], ['script' => 'super']],
            [['indent' => '-1'], ['indent' => '+1']],
            [['direction' => 'rtl']],
            [['size' => ['small', false, 'large', 'huge']]],
            [['header' => [1, 2, 3, 4, 5, 6, false]]],
            [['color' => []], ['background' => []]],
            [['font' => []]],
            [['align' => []]],
            ['clean'],
        ];
    }
}
