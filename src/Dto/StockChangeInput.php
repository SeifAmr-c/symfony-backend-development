<?php

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

class StockChangeInput
{
    public function __construct(
        #[Assert\NotEqualTo(value: 0, message: 'Send a whole number like 5 or -3.')]
        public readonly int $change,
    ) {}
}
