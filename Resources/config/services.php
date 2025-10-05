<?php

declare(strict_types=1);

use Eductool\QuillEditorBundle\Form\QuillEditorType;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return static function (ContainerConfigurator $configurator): void {
    $services = $configurator->services();

    $services
        ->set(QuillEditorType::class)
        ->arg('$defaultOptions', '%quill_editor.default_options%')
        ->arg('$assets', '%quill_editor.assets%')
        ->arg('$includeCdn', '%quill_editor.include_cdn%')
        ->tag('form.type');
};
