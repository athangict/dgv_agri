<?php
namespace Agri\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\View\Model\ViewModel;
use Laminas\Db\TableGateway\TableGateway;
use Laminas\Authentication\AuthenticationService;
use Interop\Container\ContainerInterface;
use Acl\Model As Acl;
use Stock\Model As Stock;
use Purchase\Model As Purchase;
use Accounts\Model As Accounts;
use Administration\Model As Administration;
use Agri\Model As Agri;
class MasterController extends AbstractActionController
{   
	private $_container;
	protected $_table; 		// database table 
    protected $_user; 		// user detail
    protected $_login_id; 	// logined user id
    protected $_login_role; // logined user role
    protected $_author; 	// logined user id
    protected $_created; 	// current date to be used as created dated
    protected $_modified; 	// current date to be used as modified date
    protected $_config; 	// configuration details
    protected $_dir; 		// default file directory
    protected $_id; 		// route parameter id, usally used by crude
    protected $_auth; 		// checking authentication
    protected $_safedataObj; //safedata controller plugin
    
	public function __construct(ContainerInterface $container)
    {
        $this->_container = $container;
    }
	/**
	 * Laminas Default TableGateway
	 * Table name as the parameter
	 * returns obj
	 */
	public function getDefaultTable($table)
	{
		$this->_table = new TableGateway($table, $this->_container->get('Laminas\Db\Adapter\Adapter'));
		return $this->_table;
	}

	/**
	 * User defined Model
	 * Table name as the parameter
	 * returns obj
	 */
	  public function getDefinedTable($table)
    {
        $definedTable = $this->_container->get($table);
        return $definedTable;
    }
    
    /**
     * initial set up
     * general variables are defined here
     */
	public function init()
	{
		$this->_auth = new AuthenticationService;
		if(!$this->_auth->hasIdentity()):
			$this->flashMessenger()->addMessage('error^ You dont have right to access this page!');
			$this->redirect()->toRoute('auth', array('action' => 'login'));
		endif;
		
		$this->_config = $this->_container->get('Config');
		
		$this->_user = $this->identity();		
		$this->_login_id = $this->_user->id;  
		$this->_login_role = $this->_user->role;  
		$this->_author = $this->_user->id;  
		
		$this->_id = $this->params()->fromRoute('id');
		
	    $this->_created = date('Y-m-d H:i:s');
		$this->_modified = date('Y-m-d H:i:s');
		//$this->_safedataObj = $this->SafeDataPlugin();
		//$this->_userloc = $this->_user->location;
		$this->_safedataObj = $this->safedata();
		$this->_connection = $this->_container->get('Laminas\Db\Adapter\Adapter')->getDriver()->getConnection();
	}
	public function damagetypeAction()
	{
		$this->init();
		return new ViewModel(array(
			'damage' =>  $this->getDefinedTable(Agri\DamageTypeTable::class)->getAll(),
			'locationObj'		=> $this->getDefinedTable(Administration\LocationTable::class),
		) );
	}
	/** 
	 * Add Damage Type Action
	 */
	public function adddamagetypeAction()
	{
		$this->init();
		
		if($this->getRequest()->isPost()){
			$form = $this->getRequest()->getpost();						
			$data = array(
					'damage_type'         => $form['damage_type'],
					'author'           => $this->_author,
					'created'          => $this->_created,
					'modified'         => $this->_modified,
			);
			$data   = $this->_safedataObj->rteSafe($data);
		
			$result = $this->getDefinedTable(Agri\DamageTypeTable::class)->save($data);
			if($result > 0){ 
				$this->flashMessenger()->addMessage("success^ Successfully added new Damage Type");
				return $this->redirect()->toRoute('agrimaster', array('action' =>'damagetype'));
			}
			else{
				$this->flashMessenger()->addMessage("error^ Failed to add new Damage Type");
				return $this->redirect()->toRoute('damagetype');
			}		
		}			
		$ViewModel = new ViewModel([
			'title' => 'Add New Farm',
			'location' 	=> $this->getDefinedTable(Administration\LocationTable::class)->getAll(),
	]);
	$ViewModel->setTerminal(True);
	return $ViewModel;
	}

	public function editdamagetypeAction()
	{
		$this->init();
		
		if($this->getRequest()->isPost()){
			$form = $this->getRequest()->getpost();						
			$data = array(
                    'id'               => $this->_id,
					'damage_type'      => $form['damage_type'],
					'author'           => $this->_author,
					'created'          => $this->_created,
					'modified'         => $this->_modified,
			);
			$data   = $this->_safedataObj->rteSafe($data);
			
			$result = $this->getDefinedTable(Agri\DamageTypeTable::class)->save($data);
			if($result > 0){ 
				$this->flashMessenger()->addMessage("success^ Successfully added edit Damage Type");
				return $this->redirect()->toRoute('agrimaster', array('action' =>'damagetype'));
			}
			else{
				$this->flashMessenger()->addMessage("error^ Failed to add edit Damage Type");
				return $this->redirect()->toRoute('damagetype');
			}		
		}			
		$ViewModel = new ViewModel([
			'title' => 'Add New Farm',
			'damage' 	=> $this->getDefinedTable(Agri\DamageTypeTable::class)->get($this->_id),
	]);
	$ViewModel->setTerminal(True);
	return $ViewModel;
	}
	public function viewplanAction()
	{
		$this->init();
		return new ViewModel(array(
			'plan' => $this->getDefinedTable(Agri\PlanningTable::class)->get($this->_id),
			'statusObj'        => $this->getDefinedTable(Acl\StatusTable::class),
			'plandtls' 		   => $this->getDefinedTable(Agri\PlanDetailsTable::class)->get(array('plan'=>$this->_id)),
			'groupObj'             => $this->getDefinedTable(Stock\ItemGroupTable::class),
			'itemObj'             => $this->getDefinedTable(Stock\ItemTable::class),
			'locationObj'		=> $this->getDefinedTable(Administration\LocationTable::class),
		) );
	}
		/**
	 *  Edit Block action
	 */
	public function commitplanAction()
	{
		$this->init();
			$data = array(	
				'id'           				=> $this->_id,
				'status'       				=> 4,
				'modified'     				=> $this->_modified,
			);
			$data = $this->_safedataObj->rteSafe($data);
			$result = $this->getDefinedTable(Agri\PlanningTable::class)->save($data);	
			if($result):
				$this->flashMessenger()->addMessage("success^ Successfully Commited Crop Planning.");
			else:
				$this->flashMessenger()->addMessage("error^ Failed to Commit Crop Planning.");
			endif;
			return $this->redirect()->toRoute('planning', array('action' =>'viewplan','id'=>$this->_id));
	}
	public function getCropsAction()
	{
		$form = $this->getRequest()->getPost();
		$type_id = $form['type_id'];

		$items = $this->getDefinedTable(Stock\ItemTable::class)->get(array('item_group'=>$type_id));
		$crops = "<option value=''></option>";
		foreach ($items as $item) {
			$crops .= "<option value='" . $item['id'] . "'>" . $item['name'] . "</option>";
		}
			echo json_encode(array(
					'crops' => $crops,
			));
			exit;
	}
	public function landpreparationAction()
	{
		$this->init();
		return new ViewModel(array(
			'method' =>  $this->getDefinedTable(Agri\LandPreparationTable::class)->getAll(),
			'locationObj'		=> $this->getDefinedTable(Administration\LocationTable::class),
		) );
	}

	public function addlandpreparationAction()
	{
		$this->init();
		
		if($this->getRequest()->isPost()){
			$form = $this->getRequest()->getpost();						
			$data = array(
					'method'         => $form['method'],
					'author'           => $this->_author,
					'created'          => $this->_created,
					'modified'         => $this->_modified,
			);
			$data   = $this->_safedataObj->rteSafe($data);
		
			$result = $this->getDefinedTable(Agri\LandPreparationTable::class)->save($data);
			if($result > 0){ 
				$this->flashMessenger()->addMessage("success^ Successfully added new Land Preparation");
				return $this->redirect()->toRoute('agrimaster', array('action' =>'landpreparation'));
			}
			else{
				$this->flashMessenger()->addMessage("error^ Failed to add new Land Preparation");
				return $this->redirect()->toRoute('landpreparation');
			}		
		}			
		$ViewModel = new ViewModel([
			'title' => 'Add Land Preparation',
			'location' 	=> $this->getDefinedTable(Administration\LocationTable::class)->getAll(),
	]);
	$ViewModel->setTerminal(True);
	return $ViewModel;
	}

	public function editlandpreparationAction()
	{
		$this->init();
		
		if($this->getRequest()->isPost()){
			$form = $this->getRequest()->getpost();						
			$data = array(
                    'id'               => $this->_id,
					'method'      => $form['method'],
					'author'           => $this->_author,
					'created'          => $this->_created,
					'modified'         => $this->_modified,
			);
			$data   = $this->_safedataObj->rteSafe($data);
			
			$result = $this->getDefinedTable(Agri\LandPreparationTable::class)->save($data);
			if($result > 0){ 
				$this->flashMessenger()->addMessage("success^ Successfully added edit Damage Type");
				return $this->redirect()->toRoute('agrimaster', array('action' =>'landpreparation'));
			}
			else{
				$this->flashMessenger()->addMessage("error^ Failed to add edit Damage Type");
				return $this->redirect()->toRoute('landpreparation');
			}		
		}			
		$ViewModel = new ViewModel([
			'title' => 'Add New Farm',
			'method' 	=> $this->getDefinedTable(Agri\LandPreparationTable::class)->get($this->_id),
	]);
	$ViewModel->setTerminal(True);
	return $ViewModel;
	}

	public function activityAction()
	{
		$this->init();
		return new ViewModel(array(
			'activity' =>  $this->getDefinedTable(Agri\ActivityTable::class)->getAll(),
			'locationObj'		=> $this->getDefinedTable(Administration\LocationTable::class),
		) );
	}

	public function addactivityAction()
	{
		$this->init();
		
		if($this->getRequest()->isPost()){
			$form = $this->getRequest()->getpost();						
			$data = array(
					'activity'         => $form['activity'],
					'author'           => $this->_author,
					'created'          => $this->_created,
					'modified'         => $this->_modified,
			);
			$data   = $this->_safedataObj->rteSafe($data);
		
			$result = $this->getDefinedTable(Agri\ActivityTable::class)->save($data);
			if($result > 0){ 
				$this->flashMessenger()->addMessage("success^ Successfully added new Activity");
				return $this->redirect()->toRoute('agrimaster', array('action' =>'activity'));
			}
			else{
				$this->flashMessenger()->addMessage("error^ Failed to add new Activity");
				return $this->redirect()->toRoute('activity');
			}		
		}			
		$ViewModel = new ViewModel([
			'title' => 'Add New Farm',
			'location' 	=> $this->getDefinedTable(Administration\LocationTable::class)->getAll(),
	]);
	$ViewModel->setTerminal(True);
	return $ViewModel;
	}

	public function editactivityAction()
	{
		$this->init();
		
		if($this->getRequest()->isPost()){
			$form = $this->getRequest()->getpost();						
			$data = array(
                    'id'               => $this->_id,
					'activity'      => $form['activity'],
					'author'           => $this->_author,
					'created'          => $this->_created,
					'modified'         => $this->_modified,
			);
			$data   = $this->_safedataObj->rteSafe($data);
			
			$result = $this->getDefinedTable(Agri\ActivityTable::class)->save($data);
			if($result > 0){ 
				$this->flashMessenger()->addMessage("success^ Successfully added edit Activity");
				return $this->redirect()->toRoute('agrimaster', array('action' =>'activity'));
			}
			else{
				$this->flashMessenger()->addMessage("error^ Failed to add edit Activity");
				return $this->redirect()->toRoute('activity');
			}		
		}			
		$ViewModel = new ViewModel([
			'title' => 'Add New Farm',
			'activity' 	=> $this->getDefinedTable(Agri\ActivityTable::class)->get($this->_id),
	]);
	$ViewModel->setTerminal(True);
	return $ViewModel;
	}

	public function irrigationtypesAction()
	{
		$this->init();
		return new ViewModel(array(
			'irrigationtypes' =>  $this->getDefinedTable(Agri\IrrigationTypeTable::class)->getAll(),
			'locationObj'		=> $this->getDefinedTable(Administration\LocationTable::class),
		) );
	}

	public function addirrigationtypesAction()
	{
		$this->init();
		
		if($this->getRequest()->isPost()){
			$form = $this->getRequest()->getpost();						
			$data = array(
					'type'             => $form['type'],
					'author'           => $this->_author,
					'created'          => $this->_created,
					'modified'         => $this->_modified,
			);
			$data   = $this->_safedataObj->rteSafe($data);
		
			$result = $this->getDefinedTable(Agri\IrrigationTypeTable::class)->save($data);
			if($result > 0){ 
				$this->flashMessenger()->addMessage("success^ Successfully added new irrigationtypes");
				return $this->redirect()->toRoute('agrimaster', array('action' =>'irrigationtypes'));
			}
			else{
				$this->flashMessenger()->addMessage("error^ Failed to add new irrigationtypes");
				return $this->redirect()->toRoute('irrigationtypes');
			}		
		}			
		$ViewModel = new ViewModel([
			'title' => 'Add New Farm',
			'location' 	=> $this->getDefinedTable(Administration\LocationTable::class)->getAll(),
	]);
	$ViewModel->setTerminal(True);
	return $ViewModel;
	}

	public function editirrigationtypesAction()
	{
		$this->init();
		
		if($this->getRequest()->isPost()){
			$form = $this->getRequest()->getpost();						
			$data = array(
                    'id'               => $this->_id,
					'type'             => $form['type'],
					'author'           => $this->_author,
					'created'          => $this->_created,
					'modified'         => $this->_modified,
			);
			$data   = $this->_safedataObj->rteSafe($data);
			
			$result = $this->getDefinedTable(Agri\IrrigationTypeTable::class)->save($data);
			if($result > 0){ 
				$this->flashMessenger()->addMessage("success^ Successfully added edit irrigationtypes");
				return $this->redirect()->toRoute('agrimaster', array('action' =>'irrigationtypes'));
			}
			else{
				$this->flashMessenger()->addMessage("error^ Failed to add edit irrigationtypes");
				return $this->redirect()->toRoute('irrigationtypes');
			}		
		}			
		$ViewModel = new ViewModel([
			'title' => 'Add New Farm',
			'irrigationtypes' 	=> $this->getDefinedTable(Agri\IrrigationTypeTable::class)->get($this->_id),
	]);
	$ViewModel->setTerminal(True);
	return $ViewModel;
	}

	public function pestmanagementAction()
	{
		$this->init();
		return new ViewModel(array(
			'pestmanagement' =>  $this->getDefinedTable(Agri\PestManagementTable::class)->getAll(),
			'locationObj'		=> $this->getDefinedTable(Administration\LocationTable::class),
		) );
	}

	public function addpestmanagementAction()
	{
		$this->init();
		
		if($this->getRequest()->isPost()){
			$form = $this->getRequest()->getpost();						
			$data = array(
					'measure'         => $form['measure'],
					'author'           => $this->_author,
					'created'          => $this->_created,
					'modified'         => $this->_modified,
			);
			$data   = $this->_safedataObj->rteSafe($data);
		
			$result = $this->getDefinedTable(Agri\PestManagementTable::class)->save($data);
			if($result > 0){ 
				$this->flashMessenger()->addMessage("success^ Successfully added new Damage Type");
				return $this->redirect()->toRoute('agrimaster', array('action' =>'pestmanagement'));
			}
			else{
				$this->flashMessenger()->addMessage("error^ Failed to add new Damage Type");
				return $this->redirect()->toRoute('agrimaster');
			}		
		}			
		$ViewModel = new ViewModel([
			'title' => 'Add New Pest Management',
			'location' 	=> $this->getDefinedTable(Administration\LocationTable::class)->getAll(),
	]);
	$ViewModel->setTerminal(True);
	return $ViewModel;
	}

	public function editpestmanagementAction()
	{
		$this->init();
		
		if($this->getRequest()->isPost()){
			$form = $this->getRequest()->getpost();						
			$data = array(
                    'id'               => $this->_id,
					'measure'      => $form['measure'],
					'author'           => $this->_author,
					'created'          => $this->_created,
					'modified'         => $this->_modified,
			);
			$data   = $this->_safedataObj->rteSafe($data);
			
			$result = $this->getDefinedTable(Agri\PestManagementTable::class)->save($data);
			if($result > 0){ 
				$this->flashMessenger()->addMessage("success^ Successfully added edit Damage Type");
				return $this->redirect()->toRoute('agrimaster', array('action' =>'pestmanagement'));
			}
			else{
				$this->flashMessenger()->addMessage("error^ Failed to add edit Damage Type");
				return $this->redirect()->toRoute('agrimaster');
			}		
		}			
		$ViewModel = new ViewModel([
			'title' => 'Add New Farm',
			'pestmanagement' 	=> $this->getDefinedTable(Agri\PestManagementTable::class)->get($this->_id),
	]);
	$ViewModel->setTerminal(True);
	return $ViewModel;
	}

	public function methodAction()
	{
		$this->init();
		return new ViewModel(array(
			'method' =>  $this->getDefinedTable(Agri\MethodTable::class)->getAll(),
			'locationObj'		=> $this->getDefinedTable(Administration\LocationTable::class),
		) );
	}

	public function addmethodAction()
	{
		$this->init();
		
		if($this->getRequest()->isPost()){
			$form = $this->getRequest()->getpost();						
			$data = array(
					'method'         => $form['method'],
					'author'           => $this->_author,
					'created'          => $this->_created,
					'modified'         => $this->_modified,
			);
			$data   = $this->_safedataObj->rteSafe($data);
		
			$result = $this->getDefinedTable(Agri\MethodTable::class)->save($data);
			if($result > 0){ 
				$this->flashMessenger()->addMessage("success^ Successfully added new Method");
				return $this->redirect()->toRoute('agrimaster', array('action' =>'method'));
			}
			else{
				$this->flashMessenger()->addMessage("error^ Failed to add new method");
				return $this->redirect()->toRoute('agrimaster');
			}		
		}			
		$ViewModel = new ViewModel([
			'title' => 'Add Method',
			'location' 	=> $this->getDefinedTable(Administration\LocationTable::class)->getAll(),
	]);
	$ViewModel->setTerminal(True);
	return $ViewModel;
	}

	public function editmethodAction()
	{
		$this->init();
		
		if($this->getRequest()->isPost()){
			$form = $this->getRequest()->getpost();						
			$data = array(
                    'id'               => $this->_id,
					'method'      => $form['method'],
					'author'           => $this->_author,
					'created'          => $this->_created,
					'modified'         => $this->_modified,
			);
			$data   = $this->_safedataObj->rteSafe($data);
			
			$result = $this->getDefinedTable(Agri\MethodTable::class)->save($data);
			if($result > 0){ 
				$this->flashMessenger()->addMessage("success^ Successfully added edit method");
				return $this->redirect()->toRoute('agrimaster', array('action' =>'method'));
			}
			else{
				$this->flashMessenger()->addMessage("error^ Failed to add edit method");
				return $this->redirect()->toRoute('method');
			}		
		}			
		$ViewModel = new ViewModel([
			'title' => 'Edit Method',
			'method' 	=> $this->getDefinedTable(Agri\MethodTable::class)->get($this->_id),
	]);
	$ViewModel->setTerminal(True);
	return $ViewModel;
	}
}


