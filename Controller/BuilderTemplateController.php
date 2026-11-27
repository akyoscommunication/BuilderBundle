<?php

namespace Akyos\BuilderBundle\Controller;

use Akyos\BuilderBundle\AkyosBuilderBundle;
use Akyos\BuilderBundle\Entity\BuilderOptions;
use Akyos\BuilderBundle\Entity\BuilderTemplate;
use Akyos\BuilderBundle\Entity\Component;
use Akyos\BuilderBundle\Form\BuilderTemplateType;
use Akyos\BuilderBundle\Form\Handler\BuilderHandler;
use Akyos\BuilderBundle\Repository\BuilderTemplateRepository;
use Akyos\CoreBundle\Services\CoreService;
use Knp\Component\Pager\PaginatorInterface;
use Psr\Container\ContainerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\KernelInterface;
use Symfony\Component\Routing\Attribute\Route;

/**
 * @isGranted("modeles-du-builder")
 */
#[Route(path: '/admin/builder/templates', name: 'builder_template_')]
class BuilderTemplateController extends AbstractController
{
	use \Akyos\CoreBundle\Controller\DoctrineHelperTrait;

    /**
     * @param BuilderTemplateRepository $builderTemplateRepository
     * @param PaginatorInterface $paginator
     * @param Request $request
     *
     * @return Response
     */
    #[Route(path: '/', name: 'index', methods: ['GET'])]
    public function index(BuilderTemplateRepository $builderTemplateRepository, PaginatorInterface $paginator, Request $request): Response
    {
        $query = $builderTemplateRepository->createQueryBuilder('a');
        if($request->query->get('search')) {
            $query
                ->andWhere('a.title LIKE :keyword')
                ->setParameter('keyword', '%'.$request->query->get('search').'%')
            ;
        }
        $els = $paginator->paginate($query->getQuery(), $request->query->getInt('page',1),12);

        return $this->render('@AkyosCore/crud/index.html.twig', [
            'els' => $els,
            'title' => 'Templates de page builder',
            'entity' => 'BuilderTemplate',
            'route' => 'builder_template',
            'fields' => [
                'ID' => 'Id',
                'Titre du template' => 'Title',
            ],
        ]);
    }

    /**
     * @param Request $request
     * @param KernelInterface $kernel
     *
     * @return Response
     * @throws Exception
     */
    #[Route(path: '/new', name: 'new', methods: ['GET', 'POST'])]
    public function new(Request $request, KernelInterface $kernel): Response
    {
        $entityManager = $this->getDoctrine()->getManager();
        $builderTemplate = new BuilderTemplate();
        $builderTemplate->setTitle("Nouveau template");
        $entityManager->persist($builderTemplate);
        $entityManager->flush();

        return $this->redirectToRoute('builder_template_edit', ['id' => $builderTemplate->getId()]);
    }

    /**
     * @param Request $request
     * @param BuilderTemplate $builderTemplate
     * @param BuilderHandler $builderHandler
     * @param ContainerInterface $container
     * @return Response
     */
    #[Route(path: '/{id}/edit', name: 'edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, BuilderTemplate $builderTemplate, BuilderHandler $builderHandler, ContainerInterface $container): Response
    {
        $form = $this->createForm(BuilderTemplateType::class, $builderTemplate);
        if ($builderHandler->edit($form, $request, 'BuilderTemplate', $container)) {
            return $this->redirect($request->getUri());
        }

        return $this->render('@AkyosCore/crud/edit.html.twig', [
            'el' => $builderTemplate,
            'title' => 'BuilderTemplate',
            'entity' => BuilderTemplate::class,
            'route' => 'builder_template',
            'form' => $form->createView(),
        ]);
    }

    /**
     * @param Request $request
     * @param BuilderTemplate $builderTemplate
     * @param CoreService $coreService
     * @param ContainerInterface $container
     *
     * @return Response
     */
    #[Route(path: '/{id}', name: 'delete', methods: ['DELETE'])]
    public function delete(Request $request, BuilderTemplate $builderTemplate, CoreService $coreService, ContainerInterface $container): Response
    {
        $entity = 'BuilderTemplate';
        if ($this->isCsrfTokenValid('delete'.$builderTemplate->getId(), $request->request->get('_token'))) {
            $entityManager = $this->getDoctrine()->getManager();

            if ($coreService->checkIfBundleEnable(AkyosBuilderBundle::class, BuilderOptions::class, $entity)) {
                $container->get('render.builder')->onDeleteEntity($entity, $builderTemplate->getId());
            }

            $entityManager->remove($builderTemplate);
            $entityManager->flush();
        }

        return $this->redirectToRoute('builder_template_index');
    }
}
