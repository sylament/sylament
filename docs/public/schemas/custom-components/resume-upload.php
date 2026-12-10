<?php

declare(strict_types=1);

namespace App\Sylament\Schemas\Components;

use Sylament\Schemas\Components\Component;
use Sylament\Schemas\Components\Contracts\AcceptsUploadedFiles;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\File\UploadedFile;

class ResumeUpload extends Component implements AcceptsUploadedFiles
{
    protected string $template = 'sylament/schemas/components/resume-upload.html.twig';

    public function __construct(
        #[Autowire('%kernel.project_dir%/var/resumes')]
        private readonly string $directory,
    ) {}

    public static function make(): static
    {
        $static = static::newInstance();

        $static->configure();

        return $static;
    }

    public function acceptUploadedFile(
        string $fileKey,
        UploadedFile $file,
    ): ?array {
        if ($file->getMimeType() !== 'application/pdf') {
            return ['ok' => false, 'message' => 'Upload a PDF.'];
        }

        $file->move($this->directory, uniqid() . '.pdf');

        return ['ok' => true, 'fileKey' => $fileKey];
    }
}

return ResumeUpload::class;
