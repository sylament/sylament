<?php

declare(strict_types=1);

namespace App\Sylament\Resources\PostSections;

use App\Entity\PostSection;
use App\Sylament\Resources\Posts\PostResource;
use Sylament\Panels\Resources\ParentResourceRegistration;
use Sylament\Panels\Resources\Resource;

final class NamedAssociationPostSectionResource extends Resource
{
    protected static ?string $recordClass = PostSection::class;

    protected static ?string $parentResource = PostResource::class;

    public function getParentResourceRegistration(): ?ParentResourceRegistration
    {
        return parent::getParentResourceRegistration()
            ?->relationship('sections');
    }
}

return NamedAssociationPostSectionResource::class;
