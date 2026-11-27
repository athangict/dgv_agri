<?php
namespace Livestock\Controller;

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

class BreedController extends AbstractActionController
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
	public function breedAction()
{
    $this->init();
    $request = $this->getRequest();

    // Default location to "-1" (All)
    $location = '-1';

    if ($request->isPost()) {
        $form = $request->getPost();
        if (!empty($form['location'])) {
            $location = $form['location'];  // Get selected location
        }
    }

    $data = array(
        'location' => $location,
    );

    return new ViewModel(array(
        'breed' => $this->getDefinedTable(Livestock\BreedTable::class)->getDateWise($data), // Filtered data
        'locationObj' => $this->getDefinedTable(Administration\LocationTable::class),
        'location' => $this->getDefinedTable(Administration\LocationTable::class)->getAll(),
        'data' => $data, // Pass selected location to view
		'breedObj'   => $this->getDefinedTable(Livestock\BreedBrandTable::class),
		 'sourceObj'   => $this->getDefinedTable(Livestock\BreedSourceTable::class),
    ));
}
	/** 
	 * Add Purchase Order Action
	 */
	public function addbreedAction()
	{
		$this->init();
		
		if($this->getRequest()->isPost()){
			$form = $this->getRequest()->getpost();		
				$getNo = $this->getDefinedTable(Livestock\BreedTable::class)->getLastNo();
		if($getNo > 0){
			$Number = $getNo+1;
		}
		else{
			$Number =1;
		}				
			$data = array(
					'cattle_no'          => $Number ,
					'location'         => $form['location'],
					'date'          => $form['date'], 
					'remarks'              => $form['remarks'],
					
					'breed'          => $form['breed'],
					'source'          => $form['source'],
					'cost'        => $form['cost'],
					'calving_no'              => $form['calving_no'],
					'calving_date' 			=>  $form['calving_date'],
					'calf_sex'           => $form['calf_sex'],
					'milking_start'          => $form['milking_start'],
					'milking_end'         => $form['milking_end'],
					'milk_yield'         => $form['milk_yield'],
			);
			$data   = $this->_safedataObj->rteSafe($data);
			$result = $this->getDefinedTable(Livestock\BreedTable::class)->save($data);
			if($result > 0){ 
				$this->flashMessenger()->addMessage("success^ Successfully added new Breed :");
				return $this->redirect()->toRoute('breed', array('action' =>'breed', 'id' => $result));
			}
			else{
				$this->flashMessenger()->addMessage("error^ Failed to add new Breed");
				return $this->redirect()->toRoute('breed', array('action' =>'addbreed'));
			}		
		}		
		return new ViewModel( array(
				'location' 	=> $this->getDefinedTable(Administration\LocationTable::class)->getAll(),
				'breed'    => $this->getDefinedTable(Livestock\BreedBrandTable::class)->getAll(),
            'source'   => $this->getDefinedTable(Livestock\BreedSourceTable::class)->getAll(),
				
		));		 
	}
	public function editbreedAction()
	{
		$this->init();
		
		if($this->getRequest()->isPost()){
			$form = $this->getRequest()->getpost();						
			$data = array(
                    'id'               => $this->_id,
					'date'          => $form['date'],
					'cattle_no'          => $form['cattle_no'],
					'breed'          => $form['breed'],
					'source'          => $form['source'],
					'cost'        => $form['cost'],
					'calving_no'              => $form['calving_no'],
					'calving_date' 			=>  $form['calving_date'],
					'calf_sex'           => $form['calf_sex'],
					'milking_start'          => $form['milking_start'],
					'milking_end'         => $form['milking_end'],
					'milk_yield'         => $form['milk_yield'],
			);
			$data   = $this->_safedataObj->rteSafe($data);
			
			$result = $this->getDefinedTable(Livestock\BreedTable::class)->save($data);
			if($result > 0){ 
				$this->flashMessenger()->addMessage("success^ Successfully added edit Breed");
				return $this->redirect()->toRoute('breed', array('action' =>'breed'));
			}
			else{
				$this->flashMessenger()->addMessage("error^ Failed to add edit Breed");
				return $this->redirect()->toRoute('breed');
			}		
		}			
		$ViewModel = new ViewModel([
			'title' => 'Edit Breed',
			'breed' 	=> $this->getDefinedTable(Livestock\BreedTable::class)->get($this->_id),
	]);
	$ViewModel->setTerminal(false);
	return $ViewModel;
	}
	public function viewbreedAction()
	{
		$this->init();
		$breed = $this->getDefinedTable(Livestock\BreedTable::class)->get($this->_id);
		return new ViewModel(array(
			'breed' => $breed,
			
			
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
		$result = $this->getDefinedTable(Livestock\CalvingDtlsTable::class)->save($data);
		$breed_id=$this->getDefinedTable(Livestock\CalvingDtlsTable::class)->getColumn($result,'breed_id');
		if($result):
			$this->flashMessenger()->addMessage("success^ Successfully commited ");
		else:
			$this->flashMessenger()->addMessage("error^ Failed to Commit");
		endif;
		return $this->redirect()->toRoute('breed',array('action'=>'calving','id'=>$breed_id));
		
	}
	public function commitmilkingdtlsAction(){
		$this->init();
		
		$data = array(
				'id'			=>$this->_id,
				'status' 		=> 4,
		);
		$data   = $this->_safedataObj->rteSafe($data);
		$result = $this->getDefinedTable(Livestock\MilkingDtlsTable::class)->save($data);
			$breed_id=$this->getDefinedTable(Livestock\MilkingDtlsTable::class)->getColumn($result,'breed_id');
		if($result):
			$this->flashMessenger()->addMessage("success^ Successfully commited ");
		else:
			$this->flashMessenger()->addMessage("error^ Failed to Commit");
		endif;
		return $this->redirect()->toRoute('breed',array('action'=>'calving','id'=>$breed_id));
		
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
                'condition'    => $form['status'],
                'remarks'     => $form['remarks'],
                'status'     => 2,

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
            'status' => $this->getDefinedTable(Livestock\StatusTable::class)->getAll(),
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
			'status' 	=> $this->getDefinedTable(Livestock\StatusTable::class)->getAll(),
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
				'status'   => 2,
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
					'milking_date'=> $form['milking_date'],
					'period'  => $form['period'],
					'litre'   => $form['litre'],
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
			'period'   => $this->getDefinedTable(Livestock\MilkingTimeTable::class)->getAll(),
			
	]);
	$ViewModel->setTerminal(false);
	return $ViewModel;
	}
}