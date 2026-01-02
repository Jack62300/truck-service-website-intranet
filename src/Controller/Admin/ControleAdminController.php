<?php
namespace App\Controller\Admin;

use App\Repository\ControleRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/admin/controle')]
class ControleAdminController extends AbstractController
{
    #[Route('/', name: 'admin_controle_index')]
    public function index(ControleRepository $repo): Response
    {
        return $this->render('admin/controle/index.html.twig', [
            'controles' => $repo->findBy([], ['dateHeure' => 'DESC']),
        ]);
    }
}