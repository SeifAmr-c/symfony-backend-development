<?php

namespace App\Dto;

class CreateProductInput extends ProductInput
{
    public int $stockQuantity = 0;
}
