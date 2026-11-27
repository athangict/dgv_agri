<?php
namespace Agri;

use Laminas\Router\Http\Segment;

return array(
    'router' => array(
        'routes' => array(  
        		'agri' => array(
        				'type'    => 'Segment',
        				'options' => array(
        						'route'       => '/agri[/:action[/:id]]',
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
        		
        		'agrimaster' => array(
					'type'    => 'Segment',
					'options' => array(
							'route'    => '/agrimaster[/:action[/:id]]',
							'constraints' => array(
									'action'     => '[a-zA-Z][a-zA-Z0-9_-]*',
									'id'     	 => '[a-zA-Z0-9_-]*',
							),
							'defaults' => array(
									'controller' => Controller\MasterController::class,
									'action'        => 'damagetype',
							),
					),
			),
				 'profile' => array(
						'type'    => 'Segment',
						'options' => array(
								'route'    => '/profile[/:action[/:id]]',
								'constraints' => array(
										'action'     => '[a-zA-Z][a-zA-Z0-9_-]*',
										'id'     	 => '[a-zA-Z0-9_-]*',
								),
								'defaults' => array(
										'controller' => Controller\ProfileController::class,
										'action'        => 'profile',
								),
						),
				),
				'planning' => array(
					'type'    => 'Segment',
					'options' => array(
							'route'    => '/planning[/:action[/:id]]',
							'constraints' => array(
									'action'     => '[a-zA-Z][a-zA-Z0-9_-]*',
									'id'     	 => '[a-zA-Z0-9_-]*',
							),
							'defaults' => array(
									'controller' => Controller\PlanningController::class,
									'action'        => 'index',
							),
					),
				),
				'production' => array(
					'type'    => 'Segment',
					'options' => array(
							'route'    => '/production[/:action[/:id]]',
							'constraints' => array(
									'action'     => '[a-zA-Z][a-zA-Z0-9_-]*',
									'id'     	 => '[a-zA-Z0-9_-]*',
							),
							'defaults' => array(
									'controller' => Controller\ProductionController::class,
									'action'        => 'index',
							),
					),
				),
				'pproduction' => array(
					'type'    => 'Segment',
					'options' => array(
							'route'    => '/pproduction[/:action[/:id]]',
							'constraints' => array(
									'action'     => '[a-zA-Z][a-zA-Z0-9_-]*',
									'id'     	 => '[a-zA-Z0-9_-]*',
							),
							'defaults' => array(
									'controller' => Controller\PproductionController::class,
									'action'        => 'index',
							),
					),
				),
				'productq' => array(
					'type'    => 'Segment',
					'options' => array(
							'route'    => '/productq[/:action[/:id]]',
							'constraints' => array(
									'action'     => '[a-zA-Z][a-zA-Z0-9_-]*',
									'id'     	 => '[a-zA-Z0-9_-]*',
							),
							'defaults' => array(
									'controller' => Controller\ProductqualityController::class,
									'action'        => 'index',
							),
					),
				),
				'cropanalytic' => array(
					'type'    => 'Segment',
					'options' => array(
							'route'    => '/cropanalytic[/:action[/:id]]',
							'constraints' => array(
									'action'     => '[a-zA-Z][a-zA-Z0-9_-]*',
									'id'     	 => '[a-zA-Z0-9_-]*',
							),
							'defaults' => array(
									'controller' => Controller\CropanalyticController::class,
									'action'        => 'cropanalytic',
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
