<?php

namespace App\Twig;

use App\Repository\CategoryRepository;
use Twig\Extension\AbstractExtension;
use Twig\Extension\GlobalsInterface;

class PhoneMenuExtension extends AbstractExtension implements GlobalsInterface
{
    public function __construct(
        private CategoryRepository $categoryRepository
    ) {}

    public function getGlobals(): array
    {
        return [
            'phoneMenuCategories' => $this->categoryRepository->findAllWithPhones()
        ];
    }
}