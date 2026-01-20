<?php

namespace App\Controller\Admin;

use App\Entity\PhoneNumber;
use App\Form\PhoneNumberType;
use App\Security\Permission;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\PhoneNumberRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\Exception\FileException;

#[Route('/admin/phone')]
#[IsGranted(Permission::ADMIN_SETTINGS)]
class PhoneNumberController extends AbstractController
{
    #[Route('/', name: 'admin_phone_index')]
    public function index(PhoneNumberRepository $repo): Response
    {
        return $this->render('admin/phone/index.html.twig', [
            'phones' => $repo->findAllWithCategory(),
        ]);
    }

    #[Route('/new', name: 'admin_phone_new')]
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        $phone = new PhoneNumber();
        $form = $this->createForm(PhoneNumberType::class, $phone);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $file = $form->get('logo')->getData();

            if ($file) {
                $filename = uniqid().'.'.$file->guessExtension();
                $file->move($this->getParameter('kernel.project_dir').'/public/uploads/logos', $filename);
                $phone->setLogo($filename);
            }

            $em->persist($phone);
            $em->flush();

            return $this->redirectToRoute('admin_phone_index');
        }

        return $this->render('admin/phone/form.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    #[Route('/{id}/edit', name: 'admin_phone_edit')]
    public function edit(Request $request, PhoneNumber $phone, EntityManagerInterface $em): Response
    {
        $form = $this->createForm(PhoneNumberType::class, $phone);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $file = $form->get('logo')->getData();

            if ($file) {
                $filename = uniqid().'.'.$file->guessExtension();
                $file->move($this->getParameter('kernel.project_dir').'/public/uploads/logos', $filename);
                $phone->setLogo($filename);
            }

            $em->flush();
            return $this->redirectToRoute('admin_phone_index');
        }

        return $this->render('admin/phone/form.html.twig', [
            'form' => $form->createView(),
        ]);
    }
}
