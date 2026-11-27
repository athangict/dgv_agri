<?php
namespace Livestock;

use Laminas\Router\Http\Segment;

return array(
    'router' => array(
        'routes' => array(  
        		'livestock' => array(
        				'type'    => 'Segment',
        				'options' => array(
        						'route'       => '/livestock[/:action[/:id]]',
        						'constraints' => array(
        								'action'  => '[a-zA-Z][a-zA-Z0-9_-]*',
        								'id'      => '[a-zA-Z0-9_-]*',
        						),
        		
        						'defaults' => array(
        								'controller' => Controller\IndexController::class,
        								'action'     => 'index',
        						),
        				),
        		),
        		
        		'livmaster' => array(
					'type'    => 'Segment',
					'options' => array(
							'route'    => '/livmaster[/:action[/:id]]',
							'constraints' => array(
									'action'     => '[a-zA-Z][a-zA-Z0-9_-]*',
									'id'     	 => '[a-zA-Z0-9_-]*',
							),
							'defaults' => array(
									'controller' => Controller\MasterController::class,
									'action'        => 'master',
							),
					),
			),
				 'breed' => array(
						'type'    => 'Segment',
						'options' => array(
								'route'    => '/breed[/:action[/:id]]',
								'constraints' => array(
										'action'     => '[a-zA-Z][a-zA-Z0-9_-]*',
										'id'     	 => '[a-zA-Z0-9_-]*',
								),
								'defaults' => array(
										'controller' => Controller\BreedController::class,
										'action'        => 'breed',
								),
						),
				),
				'feed' => array(
					'type'    => 'Segment',
					'options' => array(
							'route'    => '/feed[/:action[/:id]]',
							'constraints' => array(
									'action'     => '[a-zA-Z][a-zA-Z0-9_-]*',
									'id'     	 => '[a-zA-Z0-9_-]*',
							),
							'defaults' => array(
									'controller' => Controller\FeedController::class,
									'action'        => 'feed',
							),
					),
				),
				'pasture' => array(
					'type'    => 'Segment',
					'options' => array(
							'route'    => '/pasture[/:action[/:id]]',
							'constraints' => array(
									'action'     => '[a-zA-Z][a-zA-Z0-9_-]*',
									'id'     	 => '[a-zA-Z0-9_-]*',
							),
							'defaults' => array(
									'controller' => Controller\PastureController::class,
									'action'        => 'pasture',
							),
					),
				),
				'fodder' => array(
					'type'    => 'Segment',
					'options' => array(
							'route'    => '/fodder[/:action[/:id]]',
							'constraints' => array(
									'action'     => '[a-zA-Z][a-zA-Z0-9_-]*',
									'id'     	 => '[a-zA-Z0-9_-]*',
							),
							'defaults' => array(
									'controller' => Controller\FodderController::class,
									'action'        => 'fodder',
							),
					),
				),
				'processing' => array(
					'type'    => 'Segment',
					'options' => array(
							'route'    => '/processing[/:action[/:id]]',
							'constraints' => array(
									'action'     => '[a-zA-Z][a-zA-Z0-9_-]*',
									'id'     	 => '[a-zA-Z0-9_-]*',
							),
							'defaults' => array(
									'controller' => Controller\ProcessingController::class,
									'action'        => 'processing',
							),
					),
				),
				'marketing' => array(
					'type'    => 'Segment',
					'options' => array(
							'route'    => '/marketing[/:action[/:id]]',
							'constraints' => array(
									'action'     => '[a-zA-Z][a-zA-Z0-9_-]*',
									'id'     	 => '[a-zA-Z0-9_-]*',
							),
							'defaults' => array(
									'controller' => Controller\MarketingController::class,
									'action'        => 'marketing',
							),
					),
				),
			),
		),		
	'view_manager' => array(
        'template_path_stack' => array(
           __DIR__ . '/../view/',
        ),
    ),
);
