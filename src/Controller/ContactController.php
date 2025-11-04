<?php

namespace App\Controller;

use App\DTOS\ContactDto;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
//Email
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
//Events
use App\Message\Notification;
use Symfony\Component\Messenger\MessageBusInterface;

final class ContactController extends AbstractController
{
    #[Route('/contact', methods: ['post'])]
    public function create(Request $request, #[MapRequestPayload] ContactDto $dto, 
        MailerInterface $mail, MessageBusInterface $bus): JsonResponse
    {
        $email = (new Email())
            ->from(new Address('test@test.com', 'Eltro Lazo'))
            ->to($dto->email)
            ->subject('FST')
            ->html('<h1>Hello MF</h1>
                    <hr/>
                    <strong>Name: '.$dto->name.'</strong>
                    <hr/>
                    <strong>Email: '.$dto->email.'</strong>
                    <hr/>
                    <strong>Name: '.$dto->message.'</strong>
                ');
        try {
            $bus->dispatch(new Notification($dto));
            $mail->send($email);
            return $this->json([
                'Status' => 'OK',
                'Message' => "Email Send",
            ], Response::HTTP_OK);

        } catch (TransportExceptionInterface $e) {
            return $this->json([
                'message' => 'Error'.$e ,
                'Status' => 'URL Unable',
            ], Response::HTTP_NOT_FOUND);
        }        
    }
}
