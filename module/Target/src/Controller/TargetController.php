<?php
namespace Target\Controller;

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
use Livestock\Model As Livestock;
use Target\Model As Target;

class TargetController extends AbstractActionController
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
	public function TargetSettingAction()
{
		$this->init();
		$year ='';
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getPost();
			
			$year = $form['year'];
			$year = ($year == 0)? date('Y'):$year;
			$data = array(
					'year' => $year,
					
			);
		}else{
			$year = ($year == 0)? date('Y'):$year;
			$data = array(
					'year' => $year,
					
					
			);
		}
		//$target_results = $this->getDefinedTable(Target\TargetTable::class)->get(array('year'=>$year));
		// $target_results = $this->getDefinedTable(Target\TargetTable::class);
		return new ViewModel(array(
			'target_results' => $this->getDefinedTable(Target\TargetTable::class)->getAll(),
			'periodObj'        => $this->getDefinedTable(Target\PeriodTable::class),
			'subperiodObj'        => $this->getDefinedTable(Target\SubPeriodTable::class),
			'data'             => $data,

			
		) );
	}
	/** 
	 * Add Purchase Order Action
	 */
	public function addtargetAction()
	{
		$this->init();
		$admin_locs = $this->getDefinedTable(Administration\UsersTable::class)->getColumn($this->_author,'admin_location');
		$admin_loc_array = explode(',',$admin_locs);
			$source_locs = $this->getDefinedTable(Administration\UsersTable::class)->getColumn($this->_author,'location');
		if($this->getRequest()->isPost()){
			$form = $this->getRequest()->getpost();						
			$data = array(
					'year'          => $form['year'],
					'location'          => $form['location'],
					'period'          => $form['period'],
					'sub_period'          => (empty($form['subperiod']))?-1:$form['subperiod'],
					'amount'        => $form['amount'],
					'note'              => $form['note'],
					'status' 			=> 2, 
			);
			$data   = $this->_safedataObj->rteSafe($data);
			$result = $this->getDefinedTable(Target\TargetTable::class)->save($data);
			if($result > 0){ 
				$this->flashMessenger()->addMessage("success^ Successfully added new Target :");
				return $this->redirect()->toRoute('target', array('action' =>'targetsetting', 'id' => $result));
			}
			else{
				$this->flashMessenger()->addMessage("error^ Failed to add new Target");
				return $this->redirect()->toRoute('target', array('action' =>'addtarget'));
			}		
		}		
		$ViewModel = new ViewModel([
			'title' => 'Add New Breed',
			'period' 	=> $this->getDefinedTable(Target\PeriodTable::class)->getAll(),
			'subperiod' 	=> $this->getDefinedTable(Target\SubPeriodTable::class)->getAll(),
			'location' 	=> $this->getDefinedTable(Administration\LocationTable::class)->getAll(),
			'locationObj'   => $this->getDefinedTable(Administration\LocationTable::class),
			'admin_location' => $admin_loc_array,
			'source_locs'=>$source_locs,
	]);
	$ViewModel->setTerminal(False);
	return $ViewModel;
	}
	
public function edittargetAction()
	{
		$this->init();
		
		if($this->getRequest()->isPost()){
			$form = $this->getRequest()->getpost();						
			$data = array(
					'id'					=> $this->_id,
					'year'          => $form['year'],
					'location'          => $form['location'],
					'period'          => $form['period'],
					'sub_period'          => (empty($form['subperiod']))?-1:$form['subperiod'],
					'amount'        => $form['amount'],
					'note'              => $form['note'],
					'status' 			=> 2, 
			);
			$data   = $this->_safedataObj->rteSafe($data);
			$result = $this->getDefinedTable(Target\TargetTable::class)->save($data);
			if($result > 0){ 
				$this->flashMessenger()->addMessage("success^ Successfully edited new Target:");
				return $this->redirect()->toRoute('target', array('action' =>'viewtarget', 'id' => $result));
			}
			else{
				$this->flashMessenger()->addMessage("error^ Failed to edit new Target");
				return $this->redirect()->toRoute('target', array('action' =>'edittarget','id'=>$this->_id));
			}		
		}		
		return new ViewModel( array(
				//'user_location' => $this->_userloc,
				'suppliers'   	=> $this->getDefinedTable(Accounts\PartyTable::class)->get(array('p.role'=>'1')),
				'target'  	=> $this->getDefinedTable(Target\TargetTable::class)->get($this->_id),
				'target_period'	=> $this->getDefinedTable(Target\PeriodTable::class)->getAll(),
				'target_subperiod'	=> $this->getDefinedTable(Target\SubPeriodTable::class)->getAll(),
				'regions'     	=> $this->getDefinedTable(Administration\RegionTable::class)->getAll(),
				'locationObj' 	=> $this->getDefinedTable(Administration\LocationTable::class)->getAll(),
				'itemcls'    	=> $this->getDefinedTable(Stock\ItemClassTable::class)->getAll(),
				'source_locs'	=> $this->getDefinedTable(Administration\UsersTable::class)->getColumn($this->_author,'location'),
				
		));		
	}
	public function viewtargetAction()
	{
		$this->init();
		$target = $this->getDefinedTable(Target\TargetTable::class)->get($this->_id);
		return new ViewModel(array(
			'target' => $target,
			'statusObj'        => $this->getDefinedTable(Acl\StatusTable::class),
			'periodObj'        => $this->getDefinedTable(Target\PeriodTable::class),
			'subperiodObj'        => $this->getDefinedTable(Target\SubPeriodTable::class),
			'locationObj' 	=> $this->getDefinedTable(Administration\LocationTable::class),
			
			
		) );
	}
		/**
	 * commit Action
	 * 
	 */
	public function commitAction(){
		$this->init();
		
		$data = array(
				'id'			=>$this->_id,
				'status' 		=> 4,
		);
		$data   = $this->_safedataObj->rteSafe($data);
		$result = $this->getDefinedTable(Target\TargetTable::class)->save($data);
		if($result):
			$this->flashMessenger()->addMessage("success^ Successfully commited ");
		else:
			$this->flashMessenger()->addMessage("error^ Failed to Commit");
		endif;
		return $this->redirect()->toRoute('target',array('action'=>'viewtarget','id'=>$this->_id));
		
	}
public function calvingAction()
{
    $this->init();
    $request = $this->getRequest();
    return new ViewModel(array(
         'calving' => $this->getDefinedTable(Livestock\CalvingDtlsTable::class)->get(array('breed_id' => $this->_id)),
		 'breed' => $this->getDefinedTable(Livestock\BreedTable::class)->get($this->_id),
         'breed_id' => $this->_id,
		 'breedObj'   => $this->getDefinedTable(Livestock\BreedBrandTable::class),
		 'sourceObj'   => $this->getDefinedTable(Livestock\BreedSourceTable::class),

    ));
}
	public function addcalvingdtlsAction()
	{
		$this->init();
		
		if($this->getRequest()->isPost()){
			$form = $this->getRequest()->getpost();						
			$data = array(
                'breed_id'    => $form['breed_id'],
                'calving_no'  => $form['calving_no'],
                'calving_date'=> $form['calving_date'],
                'calf_sex'    => $form['calf_sex'],
                'remarks'     => $form['remarks'],

			);
			$data   = $this->_safedataObj->rteSafe($data);
			$result = $this->getDefinedTable(Livestock\CalvingDtlsTable::class)->save($data);
			if($result > 0){ 
				$this->flashMessenger()->addMessage("success^ Successfully added new Breed :");
				return $this->redirect()->toRoute('breed', array('action' =>'calving', 'id' => $form['breed_id']));
			}
			else{
				$this->flashMessenger()->addMessage("error^ Failed to add new Breed");
				return $this->redirect()->toRoute('breed', array('action' =>'addcalvingdtls'));
			}		
		}		


	$ViewModel = new ViewModel(array(
		'title' => 'Add Calving Details',
            'breed_id' => $this->_id,
            'breed' => $this->getDefinedTable(Livestock\CalvingDtlsTable::class)->getAll(),
		));
		$ViewModel->setTerminal(True);
		return $ViewModel;
	}
	public function editcalvingdtlsAction()
	{
		$this->init();
		
		if($this->getRequest()->isPost()){
			$form = $this->getRequest()->getpost();						
			$data = array(
                    'id'               => $this->_id,
					'calving_no'  => $form['calving_no'],
					'calving_date'=> $form['calving_date'],
					'calf_sex'    => $form['calf_sex'],
					'remarks'     => $form['remarks'],
			);
			$data   = $this->_safedataObj->rteSafe($data);
			
			$result = $this->getDefinedTable(Livestock\MilkingDtlsTable::class)->save($data);
			if($result > 0){ 
				$this->flashMessenger()->addMessage("success^ Successfully added edit CalvingDtls");
				return $this->redirect()->toRoute('breed', array('action' =>'calving','id' => $form['breed_id']));
			}
			else{
				$this->flashMessenger()->addMessage("error^ Failed to add edit CalvingDtls");
				return $this->redirect()->toRoute('breed');
			}		
		}			
		$ViewModel = new ViewModel([
			'title' => 'Edit Breed',
			'calvingdtls' 	=> $this->getDefinedTable(Livestock\CalvingDtlsTable::class)->get($this->_id),
	]);
	$ViewModel->setTerminal(false);
	return $ViewModel;
	}
	public function milkingAction()
{
    $this->init();
    $request = $this->getRequest();
    return new ViewModel(array(
         'milking' => $this->getDefinedTable(Livestock\MilkingDtlsTable::class)->get(array('breed_id' => $this->_id)),
		 'breed' => $this->getDefinedTable(Livestock\BreedTable::class)->get($this->_id),
         'breed_id' => $this->_id,
		 'periodObj'   => $this->getDefinedTable(Livestock\MilkingTimeTable::class),

    ));
}
	public function addmilkingdtlsAction()
	{
		$this->init();
		
		if($this->getRequest()->isPost()){
			$form = $this->getRequest()->getpost();						
			$data = array(
                'breed_id'     => $form['breed_id'],
                'milking_date'=> $form['milking_date'],
                'period'  => $form['period'],
                'litre'   => $form['litre'],
                'remarks'      => $form['remarks'],


			);
			$data   = $this->_safedataObj->rteSafe($data);
			$result = $this->getDefinedTable(Livestock\MilkingDtlsTable::class)->save($data);
			if($result > 0){ 
				$this->flashMessenger()->addMessage("success^ Successfully added new Milking dtls :");
				return $this->redirect()->toRoute('breed', array('action' =>'milking', 'id' => $form['breed_id']));
			}
			else{
				$this->flashMessenger()->addMessage("error^ Failed to add new Milking dtls");
				return $this->redirect()->toRoute('breed', array('action' =>'addmilkingdtls'));
			}		
		}		


	$ViewModel = new ViewModel(array(
		'title' => 'Add Milking Details',
            'breed_id' => $this->_id,
            'breed' => $this->getDefinedTable(Livestock\MilkingDtlsTable::class)->getAll(),
			'period'   => $this->getDefinedTable(Livestock\MilkingTimeTable::class)->getAll(),
			'periodObj'   => $this->getDefinedTable(Livestock\MilkingTimeTable::class),
		));
		$ViewModel->setTerminal(True);
		return $ViewModel;
	}
	public function editmilkingdtlsAction()
	{
		$this->init();
		
		if($this->getRequest()->isPost()){
			$form = $this->getRequest()->getpost();						
			$data = array(
                    'id'               => $this->_id,
					'milking_start'=> $form['milking_start'],
					'milking_end'  => $form['milking_end'],
					'milk_yield'   => $form['milk_yield'],
					'remarks'      => $form['remarks'],
			);
			$data   = $this->_safedataObj->rteSafe($data);
			
			$result = $this->getDefinedTable(Livestock\MilkingDtlsTable::class)->save($data);
			if($result > 0){ 
				$this->flashMessenger()->addMessage("success^ Successfully added edit milkingDtls");
				return $this->redirect()->toRoute('breed', array('action' =>'milking','id' => $form['breed_id']));
			}
			else{
				$this->flashMessenger()->addMessage("error^ Failed to add edit milkingDtls");
				return $this->redirect()->toRoute('breed');
			}		
		}			
		$ViewModel = new ViewModel([
			'title' => 'Edit Breed',
			'milking' 	=> $this->getDefinedTable(Livestock\MilkingDtlsTable::class)->get($this->_id),
	]);
	$ViewModel->setTerminal(false);
	return $ViewModel;
	}
}


