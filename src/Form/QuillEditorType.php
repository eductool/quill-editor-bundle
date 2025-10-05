<?php

declare(strict_types=1);

namespace Eductool\QuillEditorBundle\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\OptionsResolver\Options;
use Symfony\Component\OptionsResolver\OptionsResolver;

class QuillEditorType extends AbstractType
{
    /** @var array<string, mixed> */
    private array $defaultOptions;

    /** @var array<string, mixed> */
    private array $assets;

    private bool $defaultIncludeCdn;

    /**
     * @param array<string, mixed> $defaultOptions
     * @param array<string, mixed> $assets
     */
    public function __construct(array $defaultOptions, array $assets, bool $includeCdn)
    {
        $this->defaultOptions = $defaultOptions;
        $this->assets = $assets;
        $this->defaultIncludeCdn = $includeCdn;
    }

    public function buildView(FormView $view, FormInterface $form, array $options): void
    {
        $editorOptions = [
            'theme' => $options['theme'],
            'modules' => $options['modules'],
            'placeholder' => $options['placeholder'],
            'readOnly' => $options['read_only'],
        ];

        $view->vars['attr']['data-quill-editor-target'] = 'input';
        $view->vars['attr']['data-quill-editor-initialized'] = '0';

        $view->vars['quill'] = [
            'options' => $editorOptions,
            'include_cdn' => $options['include_cdn'],
            'auto_initialize' => $options['auto_initialize'],
            'assets' => $this->assets,
            'height' => $options['height'],
        ];
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'compound' => false,
            'empty_data' => '',
            'theme' => $this->defaultOptions['theme'] ?? 'snow',
            'modules' => $this->defaultOptions['modules'] ?? [],
            'placeholder' => $this->defaultOptions['placeholder'] ?? null,
            'read_only' => $this->defaultOptions['read_only'] ?? false,
            'height' => $this->defaultOptions['height'] ?? null,
            'auto_initialize' => $this->defaultOptions['auto_initialize'] ?? true,
            'include_cdn' => null,
            'attr' => [],
        ]);

        $resolver->setAllowedTypes('modules', ['array']);
        $resolver->setAllowedTypes('height', ['null', 'int', 'string']);
        $resolver->setAllowedTypes('include_cdn', ['null', 'bool']);
        $resolver->setAllowedTypes('auto_initialize', ['bool']);

        $resolver->setNormalizer('modules', function (Options $options, $value) {
            /** @var array<string, mixed> $modules */
            $modules = $this->defaultOptions['modules'] ?? [];

            if ($value === []) {
                return [];
            }

            return $this->mergeRecursiveDistinct($modules, $value);
        });

        $resolver->setNormalizer('include_cdn', function (Options $options, $value) {
            if (null === $value) {
                return $this->defaultIncludeCdn;
            }

            return (bool) $value;
        });

        $resolver->setNormalizer('attr', function (Options $options, $value) {
            $value['data-quill-editor'] = 'input';

            return $value;
        });
    }

    public function getParent(): string
    {
        return TextareaType::class;
    }

    public function getBlockPrefix(): string
    {
        return 'quill_editor';
    }

    /**
     * @param array<mixed> $base
     * @param array<mixed> $override
     * @return array<mixed>
     */
    private function mergeRecursiveDistinct(array $base, array $override): array
    {
        foreach ($override as $key => $value) {
            if (is_array($value) && isset($base[$key]) && is_array($base[$key]) && !array_is_list($value) && !array_is_list($base[$key])) {
                $base[$key] = $this->mergeRecursiveDistinct($base[$key], $value);
            } else {
                $base[$key] = $value;
            }
        }

        return $base;
    }
}
