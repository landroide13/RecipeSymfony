<?php

namespace App\DTOS;
use Symfony\Component\Validator\Constraints as Assert;

class RecipeDto{

    public function __construct(

        #[Assert\NotBlank(message:'Field name is empty.')]
        #[Assert\Length(
            min: 5,
            minMessage: 'Name field needs At least 5 char.'
        )]
        public readonly string $name,

        #[Assert\NotBlank(message:'Field time is empty.')]
        public readonly string $time,

        #[Assert\NotBlank(message:'Field description is empty.')]
        public readonly string $description,

        #[Assert\Positive(message:'Field category_id must be number.')]
        public readonly string $category_id,

    ) {}
}