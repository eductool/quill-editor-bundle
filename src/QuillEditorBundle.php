<?php

namespace Eductool\QuillEditorBundle;

use Symfony\Component\HttpKernel\Bundle\Bundle;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Filesystem\Exception\IOExceptionInterface;

class QuillEditorBundle extends Bundle
{
    public function boot(): void
    {
        parent::boot();

        try {
            $filesystem = new Filesystem();
            $projectDir = $this->container->getParameter('kernel.project_dir');
            $targetDir = $projectDir . '/public/bundles/quilleditor';
            $sourceFile = __DIR__ . '/../Resources/public/quill-editor.js';
            $targetFile = $targetDir . '/quill-editor.js';

            if (!is_dir($targetDir)) {
                $filesystem->mkdir($targetDir);
            }

            if (!is_file($targetFile) || sha1_file($sourceFile) !== sha1_file($targetFile)) {
                $filesystem->copy($sourceFile, $targetFile, true);
            }
        } catch (IOExceptionInterface $exception) {
            trigger_error('[QuillEditorBundle] Failed to publish assets: ' . $exception->getMessage(), E_USER_WARNING);
        }
    }
}

