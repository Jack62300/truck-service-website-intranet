<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;

class FaqController extends AbstractController
{
    public function __construct(
        private TranslatorInterface $translator
    ) {}

    #[Route('/faq', name: 'app_faq')]
    public function index(): Response
    {
        // Build FAQ categories with questions
        $faqCategories = $this->buildFaqCategories();

        return $this->render('faq/index.html.twig', [
            'faqCategories' => $faqCategories,
        ]);
    }

    private function buildFaqCategories(): array
    {
        $t = $this->translator;

        return [
            'general' => [
                'title' => $t->trans('faq.categories.general.title'),
                'icon' => 'fas fa-info-circle',
                'color' => 'info',
                'questions' => [
                    ['q' => $t->trans('faq.categories.general.q1'), 'a' => $t->trans('faq.categories.general.a1')],
                    ['q' => $t->trans('faq.categories.general.q2'), 'a' => $t->trans('faq.categories.general.a2')],
                    ['q' => $t->trans('faq.categories.general.q3'), 'a' => $t->trans('faq.categories.general.a3')],
                    ['q' => $t->trans('faq.categories.general.q4'), 'a' => $t->trans('faq.categories.general.a4')],
                ]
            ],
            'account' => [
                'title' => $t->trans('faq.categories.account.title'),
                'icon' => 'fas fa-user-circle',
                'color' => 'primary',
                'questions' => [
                    ['q' => $t->trans('faq.categories.account.q1'), 'a' => $t->trans('faq.categories.account.a1')],
                    ['q' => $t->trans('faq.categories.account.q2'), 'a' => $t->trans('faq.categories.account.a2')],
                    ['q' => $t->trans('faq.categories.account.q3'), 'a' => $t->trans('faq.categories.account.a3')],
                    ['q' => $t->trans('faq.categories.account.q4'), 'a' => $t->trans('faq.categories.account.a4')],
                ]
            ],
            'planning' => [
                'title' => $t->trans('faq.categories.planning.title'),
                'icon' => 'fas fa-calendar-alt',
                'color' => 'success',
                'questions' => [
                    ['q' => $t->trans('faq.categories.planning.q1'), 'a' => $t->trans('faq.categories.planning.a1')],
                    ['q' => $t->trans('faq.categories.planning.q2'), 'a' => $t->trans('faq.categories.planning.a2')],
                    ['q' => $t->trans('faq.categories.planning.q3'), 'a' => $t->trans('faq.categories.planning.a3')],
                    ['q' => $t->trans('faq.categories.planning.q4'), 'a' => $t->trans('faq.categories.planning.a4')],
                    ['q' => $t->trans('faq.categories.planning.q5'), 'a' => $t->trans('faq.categories.planning.a5')],
                ]
            ],
            'timeoff' => [
                'title' => $t->trans('faq.categories.timeoff.title'),
                'icon' => 'fas fa-umbrella-beach',
                'color' => 'warning',
                'questions' => [
                    ['q' => $t->trans('faq.categories.timeoff.q1'), 'a' => $t->trans('faq.categories.timeoff.a1')],
                    ['q' => $t->trans('faq.categories.timeoff.q2'), 'a' => $t->trans('faq.categories.timeoff.a2')],
                    ['q' => $t->trans('faq.categories.timeoff.q3'), 'a' => $t->trans('faq.categories.timeoff.a3')],
                    ['q' => $t->trans('faq.categories.timeoff.q4'), 'a' => $t->trans('faq.categories.timeoff.a4')],
                ]
            ],
            'controls' => [
                'title' => $t->trans('faq.categories.controls.title'),
                'icon' => 'fas fa-clipboard-check',
                'color' => 'danger',
                'questions' => [
                    ['q' => $t->trans('faq.categories.controls.q1'), 'a' => $t->trans('faq.categories.controls.a1')],
                    ['q' => $t->trans('faq.categories.controls.q2'), 'a' => $t->trans('faq.categories.controls.a2')],
                    ['q' => $t->trans('faq.categories.controls.q3'), 'a' => $t->trans('faq.categories.controls.a3')],
                    ['q' => $t->trans('faq.categories.controls.q4'), 'a' => $t->trans('faq.categories.controls.a4')],
                    ['q' => $t->trans('faq.categories.controls.q5'), 'a' => $t->trans('faq.categories.controls.a5')],
                ]
            ],
            'rounds' => [
                'title' => $t->trans('faq.categories.rounds.title'),
                'icon' => 'fas fa-route',
                'color' => 'purple',
                'questions' => [
                    ['q' => $t->trans('faq.categories.rounds.q1'), 'a' => $t->trans('faq.categories.rounds.a1')],
                    ['q' => $t->trans('faq.categories.rounds.q2'), 'a' => $t->trans('faq.categories.rounds.a2')],
                    ['q' => $t->trans('faq.categories.rounds.q3'), 'a' => $t->trans('faq.categories.rounds.a3')],
                    ['q' => $t->trans('faq.categories.rounds.q4'), 'a' => $t->trans('faq.categories.rounds.a4')],
                ]
            ],
            'keys' => [
                'title' => $t->trans('faq.categories.keys.title'),
                'icon' => 'fas fa-key',
                'color' => 'warning',
                'questions' => [
                    ['q' => $t->trans('faq.categories.keys.q1'), 'a' => $t->trans('faq.categories.keys.a1')],
                    ['q' => $t->trans('faq.categories.keys.q2'), 'a' => $t->trans('faq.categories.keys.a2')],
                    ['q' => $t->trans('faq.categories.keys.q3'), 'a' => $t->trans('faq.categories.keys.a3')],
                ]
            ],
            'incidents' => [
                'title' => $t->trans('faq.categories.incidents.title'),
                'icon' => 'fas fa-exclamation-triangle',
                'color' => 'danger',
                'questions' => [
                    ['q' => $t->trans('faq.categories.incidents.q1'), 'a' => $t->trans('faq.categories.incidents.a1')],
                    ['q' => $t->trans('faq.categories.incidents.q2'), 'a' => $t->trans('faq.categories.incidents.a2')],
                    ['q' => $t->trans('faq.categories.incidents.q3'), 'a' => $t->trans('faq.categories.incidents.a3')],
                    ['q' => $t->trans('faq.categories.incidents.q4'), 'a' => $t->trans('faq.categories.incidents.a4')],
                ]
            ],
            'sos' => [
                'title' => $t->trans('faq.categories.sos.title'),
                'icon' => 'fas fa-bell',
                'color' => 'danger',
                'questions' => [
                    ['q' => $t->trans('faq.categories.sos.q1'), 'a' => $t->trans('faq.categories.sos.a1')],
                    ['q' => $t->trans('faq.categories.sos.q2'), 'a' => $t->trans('faq.categories.sos.a2')],
                    ['q' => $t->trans('faq.categories.sos.q3'), 'a' => $t->trans('faq.categories.sos.a3')],
                ]
            ],
            'shop' => [
                'title' => $t->trans('faq.categories.shop.title'),
                'icon' => 'fas fa-shopping-cart',
                'color' => 'pink',
                'questions' => [
                    ['q' => $t->trans('faq.categories.shop.q1'), 'a' => $t->trans('faq.categories.shop.a1')],
                    ['q' => $t->trans('faq.categories.shop.q2'), 'a' => $t->trans('faq.categories.shop.a2')],
                    ['q' => $t->trans('faq.categories.shop.q3'), 'a' => $t->trans('faq.categories.shop.a3')],
                ]
            ],
            'technical' => [
                'title' => $t->trans('faq.categories.technical.title'),
                'icon' => 'fas fa-cogs',
                'color' => 'secondary',
                'questions' => [
                    ['q' => $t->trans('faq.categories.technical.q1'), 'a' => $t->trans('faq.categories.technical.a1')],
                    ['q' => $t->trans('faq.categories.technical.q2'), 'a' => $t->trans('faq.categories.technical.a2')],
                    ['q' => $t->trans('faq.categories.technical.q3'), 'a' => $t->trans('faq.categories.technical.a3')],
                    ['q' => $t->trans('faq.categories.technical.q4'), 'a' => $t->trans('faq.categories.technical.a4')],
                ]
            ],
        ];
    }
}
