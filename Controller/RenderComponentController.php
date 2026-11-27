<?php

namespace Akyos\BuilderBundle\Controller;

use Akyos\BuilderBundle\Entity\Component;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Container\ContainerInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpKernel\KernelInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Twig\Environment;


class RenderComponentController
{
    private $appKernel;
    private $em;
    private $request;
    protected $container;
    private $twig;

    public function __construct(KernelInterface $appKernel, EntityManagerInterface $entityManager, ContainerInterface $container, RequestStack $request, Environment $twig)
    {
        $this->appKernel = $appKernel;
        $this->container = $container;
        $this->request = $request;
        $this->em = $entityManager;
        $this->twig = $twig;
    }

    private function renderView(string $view, array $parameters = []): string
    {
        return $this->twig->render($view, $parameters);
    }

    private function createNotFoundException(string $message): NotFoundHttpException
    {
        return new NotFoundHttpException($message);
    }

    public function renderComponent(Component $component, $edit = false, $type = null, $typeId = null)
    {
        $slug = $component->getComponentTemplate()->getSlug();

        $builderClassName = '\Akyos\BuilderBundle\Components\\'.$this->camelCase($slug).'\\'.$this->camelCase($slug).'ComponentController';
        $appClassName = '\App\Components\\'.$this->camelCase($slug).'\\'.$this->camelCase($slug).'ComponentController';

        $params['edit'] = $edit;
        $params['type'] = $type;
        $params['typeId'] = $typeId;
        $params['component'] = $component;
        $params['values'] = array();
        $params['customClasses'] = $component->getCustomClasses();
        $params['customId'] = $component->getCustomId();

        $comp = $this->container->get('component.'.strtolower($slug));

        if(class_exists($appClassName)) {
            $view = $comp->getTemplateName($params);
            foreach ($component->getComponentValues() as $value) {
                if($value->getComponentField()->getType()=== 'entity'){
                    $params['values'][$value->getComponentField()->getSlug()] = $this->em->getRepository($value->getComponentField()->getEntity())->find((int)$value->getValue());
                }else{
                    $params['values'][$value->getComponentField()->getSlug()] = $value->getValue();
                }
            }

            $params = $comp->getParameters($params);
            if($params instanceof Response) {
                return $params;
            }

            return $this->renderView('@Components/'.$view, $params);

        } elseif(class_exists($builderClassName)) {
            $view = $comp->getTemplateName($params);
            foreach ($component->getComponentValues() as $value) {
                if($value->getComponentField()->getType()=== 'entity'){
                    $params['values'][$value->getComponentField()->getSlug()] = $this->em->getRepository($value->getComponentField()->getEntity())->find((int)$value->getValue());
                }else{
                    $params['values'][$value->getComponentField()->getSlug()] = $value->getValue();
                }
            }

            $params = $comp->getParameters($params);
            if($params instanceof Response) {
                return $params;
            }

            return $this->renderView($view, $params);

        } else {
            throw $this->createNotFoundException('Le controller pour ce composant n\'existe pas! : '.$slug);
        }
    }

    public function renderComponentBySlug($componentSlug, $values, $component, $edit, $type, $typeId)
    {
        $builderClassName = '\Akyos\BuilderBundle\Components\\'.$this->camelCase($componentSlug).'\\'.$this->camelCase($componentSlug).'ComponentController';
        $appClassName = '\App\Components\\'.$this->camelCase($componentSlug).'\\'.$this->camelCase($componentSlug).'ComponentController';

        $params['values'] = $values;
        $params['component'] = $component;
        $params['edit'] = $edit;
        $params['type'] = $type;
        $params['typeId'] = $typeId;

        if(class_exists($appClassName)) {
            $comp = $this->container->get('component.'.strtolower($componentSlug));
            $view = $comp->getTemplateName();
            $params = $comp->getParameters($params);
            if($params instanceof Response) {
                return $params;
            }
            return $this->renderView('@Components/'.$view, $params);

        } elseif(class_exists($builderClassName)) {
            $comp = $this->container->get('component.'.strtolower($componentSlug));
            $view = $comp->getTemplateName();
            $params = $comp->getParameters($params);
            if($params instanceof Response) {
                return $params;
            }
            return $this->renderView($view, $params);

        } else {
            throw $this->createNotFoundException('Le controller pour ce composant n\'existe pas!');
        }
    }

    public static function camelCase($str, array $noStrip = [])
    {
        // non-alpha and non-numeric characters become spaces
        $str = preg_replace('/[^a-z0-9' . implode("", $noStrip) . ']+/i', ' ', $str);
        $str = trim($str);
        // uppercase the first character of each word
        $str = ucwords($str);
        $str = str_replace(" ", "", $str);
//        $str = lcfirst($str);

        return $str;
    }
}
