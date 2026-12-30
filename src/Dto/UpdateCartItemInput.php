<?php

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

class UpdateCartItemInput
{
    public function __construct(
        #[Assert\Positive(message: 'Quantity must be a whole number, 1 or more.')]
        public readonly int $quantity,
    ) {}
}
