<?php

namespace App\DTOS;
use Symfony\Component\Validator\Constraints as Assert;

class CategoryDto{

    public function __construct(

        #[Assert\NotBlank(message:'Field name is empty.')]
        #[Assert\Length(
            min: 5,
            minMessage: 'Name field needs At least 5 char.'
        )]
        public readonly string $name
    ) {}
}










