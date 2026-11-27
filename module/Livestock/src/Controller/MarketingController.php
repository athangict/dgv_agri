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

class MarketingController extends AbstractActionController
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
	public function marketingAction()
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
			'marketing' => $this->getDefinedTable(Livestock\MarketingTable::class)->getDateWise($data), // Filtered data
			'locationObj' => $this->getDefinedTable(Administration\LocationTable::class),
			'location' => $this->getDefinedTable(Administration\LocationTable::class)->getAll(),
			'data' => $data, // Pass selected location to view
		));
}
	/** 
	 * Add Purchase Order Action
	 */
	public function addmarketingAction()
	{
		$this->init();
		
		if($this->getRequest()->isPost()){
			$form = $this->getRequest()->getpost();						
			$data = array(
					'location'         => $form['location'], 
					'remarks'              => $form['remarks'],
					'date'          => $form['date'],
					'item_group'          => $form['types'],
					'items'          => $form['crop'],
					'quantityproduced'          => $form['quantity_produced'],
					'quantitysold'          => $form['quantity_sold'],
					'quantityprocessed'        => $form['quantity_processed'],
					'processedquantitysold'              => $form['processed_quantity_sold'],
					'remarks' 			=>  $form['remarks'],
					
			);
			$data   = $this->_safedataObj->rteSafe($data);
			//echo '<pre>';print_r($data);exit;
			$result = $this->getDefinedTable(Livestock\MarketingTable::class)->save($data);
			if($result > 0){ 
				$this->flashMessenger()->addMessage("success^ Successfully added new Marketing :");
				return $this->redirect()->toRoute('marketing', array('action' =>'marketing', 'id' => $result));
			}
			else{
				$this->flashMessenger()->addMessage("error^ Failed to add new Marketing");
				return $this->redirect()->toRoute('marketing', array('action' =>'addmarketing'));
			}		
		}		
		return new ViewModel( array(
				//'user_location' => $this->_userloc,
				//'suppliers'   	=> $this->getDefinedTable(Accounts\PartyTable::class)->get(array('p.role'=>'1')),
				//'activities'  	=> $this->getDefinedTable(Administration\ActivityTable::class)->getAll(),
				//'regions'     	=> $this->getDefinedTable(Administration\RegionTable::class)->getAll(),
				//'locationObj' 	=> $this->getDefinedTable(Administration\LocationTable::class),
				//'itemcls'    	=> $this->getDefinedTable(Stock\ItemClassTable::class)->getAll(),
				//'source_locs'	=> $this->getDefinedTable(Administration\UsersTable::class)->getColumn($this->_author,'location'),
				//'tender_type'	=> $this->getDefinedTable(Tender\TenderTypeTable::class)->getAll(),
				//'target_period'	=> $this->getDefinedTable(Tender\TargetPeriodTable::class)->getAll(),
				'location' 	=> $this->getDefinedTable(Administration\LocationTable::class)->getAll(),
				'item'    	=> $this->getDefinedTable(Stock\ItemTable::class)->getAll(),
				'itemGroup'    	=> $this->getDefinedTable(Stock\ItemGroupTable::class)->get(array('item_class'=>[1,2])),
				
		));		 
	}
	public function editmarketingAction()
	{
		$this->init();
		
		if($this->getRequest()->isPost()){
			$form = $this->getRequest()->getpost();						
			$data = array(
                    'id'               => $this->_id,
					'date'          => $form['date'],
					'items'          => $form['items'],
					'quantityproduced'          => $form['quantity_produced'],
					'quantitysold'          => $form['quantity_sold'],
					'quantityprocessed'        => $form['quantity_processed'],
					'processedquantitysold'              => $form['processed_quantity_sold'],
					'remarks' 			=>  $form['remarks'],
			);
			$data   = $this->_safedataObj->rteSafe($data);
			
			$result = $this->getDefinedTable(Livestock\MarketingTable::class)->save($data);
			if($result > 0){ 
				$this->flashMessenger()->addMessage("success^ Successfully added edit Marketing");
				return $this->redirect()->toRoute('marketing', array('action' =>'marketing'));
			}
			else{
				$this->flashMessenger()->addMessage("error^ Failed to add edit Marketing");
				return $this->redirect()->toRoute(marketing);
			}		
		}			
		$ViewModel = new ViewModel([
			'title' => 'Edit Marketing',
			'marketing' 	=> $this->getDefinedTable(Livestock\MarketingTable::class)->get($this->_id),
			
	]);
	$ViewModel->setTerminal(false);
	return $ViewModel;
	}
	public function viewmarketingAction()
	{
		$this->init();
		$marketing = $this->getDefinedTable(Livestock\MarketingTable::class)->get($this->_id);
		return new ViewModel(array(
			'marketing' => $marketing,
			
			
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
				'author'	    => $this->_author,
				'modified'      => $this->_modified,
		);
		$data   = $this->_safedataObj->rteSafe($data);
		$result = $this->getDefinedTable(Tender\TargetTable::class)->save($data);
		if($result):
			$this->flashMessenger()->addMessage("success^ Successfully commited ");
		else:
			$this->flashMessenger()->addMessage("error^ Failed to Commit");
		endif;
		return $this->redirect()->toRoute('target',array('action'=>'viewtarget','id'=>$this->_id));
		
	}
	
}


