<?php

namespace App;

enum DocumentType: string
{
    case Photo = 'photo';
    case License = 'license';
    case PlatePapers = 'plate-papers';
    case Franchise = 'franchise';

    /**
     * Whether a driver must add this document before sending the application.
     * Many tricycles in Pagadian have no franchise, so that one can be left out.
     */
    public function isRequired(): bool
    {
        return $this !== self::Franchise;
    }

    /**
     * @return list<self>
     */
    public static function required(): array
    {
        return array_values(array_filter(self::cases(), fn (self $type): bool => $type->isRequired()));
    }
}
