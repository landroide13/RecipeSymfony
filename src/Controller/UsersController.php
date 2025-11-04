<?php

namespace App\Controller;

use App\Entity\User;
use App\DTOS\LoginDto;
use App\Entity\Status;
use App\DTOS\RegisterDto;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\Address;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Mailer\MailerInterface;
//Email
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

final class UsersController extends AbstractController
{
    private $em;
    public function __construct(EntityManagerInterface $em) {
        $this->em = $em;
    }

    #[Route('/auth/login', methods:['post'])]
    public function login(Request $request, #[MapRequestPayload] LoginDto $dto, 
        UserPasswordHasherInterface $passwordHandler): JsonResponse
    {
        $user = $this->em->getRepository(User::class)->findOneBy(['email'=> $dto->email,
            'status'=>$this->em->getRepository(Status::class)->find(1)]);
        if(!$user)
        {
            return $this->json([
                'Status' => "Error",
                'message' => "Error, User Doesn't Exist",
            ], Response::HTTP_NOT_FOUND);
        }
        
        if($passwordHandler->isPasswordValid($user, $dto->password))
        {
            $date = date_create(date('Y-m-d'));
            $timestamp=date_add($date, date_interval_create_from_date_string('1 days'));
            $payload = [
                'iss'=>$request->getUriForPath(""),
                'aud'=>$user->getId(),
                'iat'=>time(),
                'exp' => strtotime($timestamp->format('Y-m-d'))
            ];
            
            $jwt = JWT::encode($payload, $_ENV['JWT_SECRET'], 'HS512');
            return $this->json(
                [
                    'id'=>$user->getId(),
                    'name'=>$user->getName(),
                    'token'=>$jwt
                    
                ], Response::HTTP_OK);
        }
        else
        {
            return $this->json([
                'Status' => "Error",
                'message' => "Error, User or Password wrong, try Again",
            ], Response::HTTP_NOT_FOUND);
        }
    }

    
    #[Route('/auth/register', methods:['post'])]
    public function create(Request $request, #[MapRequestPayload] RegisterDto $dto, 
        UserPasswordHasherInterface $passwordHandler, MailerInterface $mailer ): JsonResponse
    {
        $exist = $this->em->getRepository(User::class)->findOneBy(['email'=>$dto->email]);
        if($exist)
        {
            return $this->json([
                'Status' => "Error",
                'message' => "Error, email: {$dto->email} already Exist",
            ], Response::HTTP_NOT_FOUND);
        }

        $token = sha1(uniqid().rand(1, 100000).time());
        $entity = new User();

        $entity->setName($dto->name);
        $entity->setEmail($dto->email);
        $entity->setPassword($passwordHandler->hashPassword($entity,$dto->password));
        $entity->setRoles(['ROLE_USER']);
        $entity->setStatus($this->em->getRepository(Status::class)->find(2));
        $entity->setToken($token);
        $this->em->persist($entity);
        $this->em->flush();

        $url = $request->getUriForPath("/auth/verification/".$token);

        $email = (new Email())
            ->from(new Address('test@test.com', 'Eltro Lazo'))
            ->to($dto->email)
            ->subject('FST')
            ->html('<h1>Password Confirmation</h1>
                    <hr/>
                    <strong>Hello: '.$dto->name.' In order to activate your account: </strong>
                    <hr/>
                    <strong>Click here: <a href="'.$url.'"></a> '.$url.'</strong>
                    <hr/>
                    <strong>Thanks </strong>
                ');
        try {
            $mailer->send($email);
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
