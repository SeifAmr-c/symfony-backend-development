<?php

namespace App\Dto;

class ProductInput
{
    public ?string $name;
    public ?string $description;
    public string|int|float|null $price;
    public bool $isActive;
    public ?int $categoryId;

    public function wasSent(string $field): bool
    {
        return array_key_exists($field, get_object_vars($this));
    }
}
