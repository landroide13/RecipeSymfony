<?php

namespace App\MessageHandler;

use App\Entity\Contact;
use App\Message\Notification;

use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
class NotificationHandler
{
    private $em;
    public function __construct(EntityManagerInterface $em) {
        $this->em = $em;
    }

    public function __invoke(Notification $message)
    {
        $entity = new Contact();
        $entity->setName($message->content->name);
        $entity->setEmail($message->content->email);
        $entity->setPhone($message->content->phone);
        $entity->setMessage($message->content->message);
        $entity->setDate(new \DateTime());
        $this->em->persist($entity);
        $this->em->flush();
    }
}








