<?php

namespace App\Controller;

use App\Entity\User;
use App\Entity\Status;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;


final class VerificationController extends AbstractController
{
    private $em;
    public function __construct(EntityManagerInterface $em) {
        $this->em = $em;
    }
    
    #[Route('/auth/verification/{token}', methods:['get'])]
    public function show(string $token): Response
    {
        $user = $this->em->getRepository(User::class)->findOneBy(['token'=>$token, 
            'status'=> $this->em->getRepository(Status::class)->find(2)]);
        if(!$user)
        {
            return $this->json([
                'Status' => "Error",
                'message' => "Error, user doesn't Exist",
            ], Response::HTTP_NOT_FOUND);
        }
        
        $user -> setToken('');
        $user -> setStatus($this->em->getRepository(Status::class)->find(1));
        $this->em->flush();

        return $this->redirect('http://192.168.1.88:4200/login');
    }
}
