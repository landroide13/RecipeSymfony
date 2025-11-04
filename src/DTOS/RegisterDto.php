<?php

namespace App\DTOS;
use Symfony\Component\Validator\Constraints as Assert;

class RegisterDto{

    public function __construct(
        #[Assert\NotBlank(message:'Field name is empty.')]
        #[Assert\Type('string')]
        public readonly string $name,

        #[Assert\NotBlank(message:'Field email is empty.')]
        #[Assert\Email(message: 'Invalid email format')]
        public readonly string $email,

        #[Assert\NotBlank(message:'Field Password is empty.')]
        public readonly string $password,
    ){}
}












