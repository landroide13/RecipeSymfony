<?php
namespace App\Controller;

use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

class HomeController extends AbstractController
{

    #[Route('/')]
    public function index():JsonResponse
    {
        die("Hello MF");
    }

    #[Route('/about')]
    public function about():JsonResponse
    {
        die("Hello About");
    }

}








