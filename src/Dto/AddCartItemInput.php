<?php

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

class AddCartItemInput
{
    public function __construct(
        public readonly int $productId,

        #[Assert\Positive(message: 'Quantity must be a whole number, 1 or more.')]
        public readonly int $quantity = 1,
    ) {}
}
