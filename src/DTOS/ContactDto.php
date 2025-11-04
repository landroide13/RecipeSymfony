<?php

namespace App\DTOS;
use Symfony\Component\Validator\Constraints as Assert;

class ContactDto{

    public function __construct(

        #[Assert\NotBlank(message:'Field name is empty.')]
        #[Assert\Type('string')]
        public readonly string $name,

        #[Assert\NotBlank(message:'Field email is empty.')]
        #[Assert\Email(message:'Format email is compolsory.')]
        public readonly string $email,

        #[Assert\NotBlank(message:'Field Phone is empty.')]
        #[Assert\Type('string')]
        public readonly string $phone,

        #[Assert\NotBlank(message:'Field Message is empty.')]
        #[Assert\Type('string')]
        public readonly string $message,
    ) {}
}
