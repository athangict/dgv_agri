<?php
namespace Target;

use Laminas\Router\Http\Segment;

return array(
    'router' => array(
        'routes' => array(  
        		'index' => array(
        				'type'    => 'Segment',
        				'options' => array(
        						'route'       => '/index[/:action[/:id]]',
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
				'target' => array(
					'type'    => 'Segment',
					'options' => array(
							'route'    => '/target[/:action[/:id]]',
							'constraints' => array(
									'action'     => '[a-zA-Z][a-zA-Z0-9_-]*',
									'id'     	 => '[a-zA-Z0-9_-]*',
							),
							'defaults' => array(
									'controller' => Controller\TargetController::class,
									'action'        => 'targetsetting',
							),
					),
			),		
						),
	),	
	'view_manager' => array(
        'template_path_stack' => array(
            'purchase'=>__DIR__ . '/../view/',
        ),
		'display_exceptions' => true,
    ),
);
