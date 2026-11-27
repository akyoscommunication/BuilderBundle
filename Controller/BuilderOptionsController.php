<?php

namespace Akyos\BuilderBundle\Controller;

use Akyos\BuilderBundle\Entity\BuilderOptions;
use Akyos\BuilderBundle\Form\BuilderOptionsType;
use Akyos\BuilderBundle\Repository\BuilderOptionsRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * @isGranted("options-du-builder")
 */
#[Route(path: '/admin/builder/options', name: 'builder_options')]
class BuilderOptionsController extends AbstractController
{
	use \Akyos\CoreBundle\Controller\DoctrineHelperTrait;

    /**
     * @param BuilderOptionsRepository $builderOptionsRepository
     * @param Request $request
     * @return Response
     */
    #[Route(path: '/', name: '', methods: ['GET', 'POST'])]
    public function index(BuilderOptionsRepository $builderOptionsRepository, Request $request): Response
    {
        $builderOptions = $builderOptionsRepository->findAll();
        if(!$builderOptions) {
            $builderOptions = new BuilderOptions();
        } else {
            $builderOptions = $builderOptions[0];
        }

        $entities = array();
        $em =$this->getDoctrine()->getManager();
        $meta = $em->getMetadataFactory()->getAllMetadata();
        foreach ($meta as $m) {
            if(!preg_match('/Component|Option|Menu|ContactForm|Seo|User|PostCategory/i', $m->getName())) {
                $entities[] = $m->getName();
            }
        }

        $form = $this->createForm(BuilderOptionsType::class, $builderOptions, [
            'entities' => $entities
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager = $this->getDoctrine()->getManager();
            $entityManager->persist($builderOptions);
            $entityManager->flush();

            return $this->redirectToRoute('builder_options');
        }

        return $this->render('@AkyosBuilder/builder_options/new.html.twig', [
            'builder_option' => $builderOptions,
            'form' => $form->createView(),
        ]);
    }
}
