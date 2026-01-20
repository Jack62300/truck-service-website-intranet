<?php

namespace App\Controller;

use App\Entity\Controle;
use App\Form\ControleType;
use App\Entity\ControleVelo;
use App\Security\Permission;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

#[IsGranted(Permission::CONTROLE_VIEW)]
final class ControleController extends AbstractController
{
   #[Route('/velo/nouveau', name: 'controle_new_velo')]
    public function index(Request $request, EntityManagerInterface $em): Response
    {
        $controle = new Controle();

        $numerosVelos = [1,2,3,4,5,6,7,8,9,10,11,12,18,22,24,25,26,28];

        foreach ($numerosVelos as $numero) {
            $velo = new ControleVelo();
            $velo->setNumeroVelo($numero);
            $controle->addVelo($velo);
        }

        $form = $this->createForm(ControleType::class, $controle);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($controle);
            $em->flush();

            return $this->redirectToRoute('controle_new_velo');
        }

        return $this->render('controle/new.html.twig', [
            'form' => $form->createView(),
        ]);
    }
}
