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

class ProfileController extends AbstractActionController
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
	/** 
	 * profile Action
	 */
	public function profileAction()
{
    $this->init();
	$admin_locs = $this->getDefinedTable(Administration\UsersTable::class)->getColumn($this->_author,'admin_location');
	$admin_loc_array = explode(',',$admin_locs);
	$source_locs = $this->getDefinedTable(Administration\UsersTable::class)->getColumn($this->_author,'location');
    $request = $this->getRequest();

    // Default location to "-1" (All)
    $location = $source_locs;

    if ($request->isPost()) {
        $form = $request->getPost();
        if (!empty($form['location'])) {
            $location = $form['location'];  // Get selected location
        }
    }

    $data = array(
        'location' => $location,
    );

    $user_id=$this->_login_id;
		return new ViewModel(array(
        'profile' => $this->getDefinedTable(Agri\ProfileTable::class)->getDateWise($data), // Filtered data
        'locationObj' => $this->getDefinedTable(Administration\LocationTable::class),
        'location' => $this->getDefinedTable(Administration\LocationTable::class)->getAll(),
        'data' => $data, // Pass selected location to view
		'dzongkhagObj' => $this->getDefinedTable(Administration\DistrictTable::class),
		'villageObj' => $this->getDefinedTable(Administration\VillageTable::class),
		'gewogObj' => $this->getDefinedTable(Administration\BlockTable::class),
		'admin_location' => $admin_loc_array,
		'source_locs'=>$source_locs,
    ));
}

	/** 
	 * Add Purchase Order Action
	 */
	public function addprofileAction()
	{
		$this->init();
		$admin_locs = $this->getDefinedTable(Administration\UsersTable::class)->getColumn($this->_author,'admin_location');
$admin_loc_array = explode(',',$admin_locs);
		$source_locs = $this->getDefinedTable(Administration\UsersTable::class)->getColumn($this->_author,'location');
		if($this->getRequest()->isPost()){
			$form = $this->getRequest()->getpost();						
			$data = array(
					'name'          => $form['name'],
					'farm_id'          => $form['farm_id'],
					'location'        => $form['location'],
					'dzongkhag'        => $form['dzongkhag'],
					'gewog'        => $form['gewog'],
					'village'        => $form['village'],
					'remarks'         => $form['remarks'],
					'status' 			=> 2, 
					'author'           => $this->_author,
					'created'          => $this->_created,
					'modified'         => $this->_modified,
			);
			$data   = $this->_safedataObj->rteSafe($data);
			$result = $this->getDefinedTable(Agri\ProfileTable::class)->save($data);
			if($result > 0){ 
				$infra=$form['infra'];
				$geo_code=$form['geo_code'];
				for($i=0;$i<sizeof($infra);$i++){
					$data1=array(
						'profile'          => $result,
						'infra'          => $infra[$i],
						'geo_code'        => $geo_code[$i],
					);
					$result1 = $this->getDefinedTable(Agri\ProfileDtlsTable::class)->save($data1);
				}
				$this->flashMessenger()->addMessage("success^ Successfully added new Target :");
				return $this->redirect()->toRoute('profile', array('action' =>'viewprofile','id' => $result));
			}
			else{
				$this->flashMessenger()->addMessage("error^ Failed to add new Target");
				return $this->redirect()->toRout('profile', array('action' =>'profile'));
			}		
		}		
		$ViewModel = new ViewModel([
			'title' => 'Add New Farm',
			'location' 	=> $this->getDefinedTable(Administration\LocationTable::class)->getAll(),
			'locationObj'   => $this->getDefinedTable(Administration\LocationTable::class),
			'dzongkhags' => $this->getDefinedTable(Administration\DistrictTable::class)->getAll(),
			'admin_location' => $admin_loc_array,
			'source_locs'=>$source_locs,
	]);
	$ViewModel->setTerminal(True);
	return $ViewModel;	 
	}
	public function editprofileAction()
	{
		$this->init();
		
		if($this->getRequest()->isPost()){
			$form = $this->getRequest()->getpost();						
			$data = array(
					'id'				=> $this->_id,
					'name'          	=> $form['name'],
					'farm_id'         	=> $form['farm_id'],
					'location'        	=> $form['location'],
					'remarks'           => $form['remarks'],
					'status' 			=> 2, 
					'author'          	=> $this->_author,
					'created'          	=> $this->_created,
					'modified'         	=> $this->_modified,
			);
			$data   = $this->_safedataObj->rteSafe($data);
			$result = $this->getDefinedTable(Agri\ProfileTable::class)->save($data);
			if($result > 0){ 
				$this->flashMessenger()->addMessage("success^ Successfully updated profile");
				return $this->redirect()->toRoute('profile', array('action' =>'viewprofile','id' => $result));
			}
			else{
				$this->flashMessenger()->addMessage("error^ Failed to update profile");
				return $this->redirect()->toRoute('profile', array('action' =>'profile'));
			}		
		}		
		$ViewModel = new ViewModel([
			'title' => 'Edit Farm',
			'location' 	=> $this->getDefinedTable(Administration\LocationTable::class)->getAll(),
			'id'			=> $this->_id,
			'profile' => $this->getDefinedTable(Agri\ProfileTable::class)->get($this->_id),
			//'profiledtls' => $this->getDefinedTable(Agri\ProfiledtlsTable::class)->get($this->_id),
		]);
		$ViewModel->setTerminal(true);
		return $ViewModel;	 
	}
	public function editprofiledtlsAction()
	{
		$this->init();
		
		if($this->getRequest()->isPost()){
			$form = $this->getRequest()->getpost();						
			$data = array(
					'id'				=> $this->_id,
					'infra'          	=> $form['infra'],
					'geo_code'         	=> $form['geo_code'],
			);
			$data   = $this->_safedataObj->rteSafe($data);
			$result = $this->getDefinedTable(Agri\ProfileDtlsTable::class)->save($data);
			if($result > 0){ 
				$this->flashMessenger()->addMessage("success^ Successfully updated profile");
				return $this->redirect()->toRoute('profile',array('action' =>'profile','id' => $result));
			}
			else{
				$this->flashMessenger()->addMessage("error^ Failed to update profile");
				return $this->redirect()->toRoute('profile', array('action' =>'editprofiledtls'));
			}		
		}		
		$ViewModel = new ViewModel([
			'title' => 'Edit Farm',
			'location' 	=> $this->getDefinedTable(Administration\LocationTable::class)->getAll(),
			'id'			=> $this->_id,
			'profiledtls' => $this->getDefinedTable(Agri\ProfileDtlsTable::class)->get($this->_id),
		]);
		$ViewModel->setTerminal(true);
		return $ViewModel;	 
	}

	public function viewtargetAction()
	{
		$this->init();
		$target = $this->getDefinedTable(Tender\TargetTable::class)->get($this->_id);
		return new ViewModel(array(
			'target' => $target,
			'statusObj'        => $this->getDefinedTable(Acl\StatusTable::class),
			'periodObj'        => $this->getDefinedTable(Tender\TargetPeriodTable::class),
			'typeObj'        => $this->getDefinedTable(Tender\TenderTypeTable::class),
			
		) );
	}

	public function viewprofileAction()
	{
		$this->init();
		return new ViewModel(array(
			'profile' => $this->getDefinedTable(Agri\ProfileTable::class)->get($this->_id),
			'statusObj'        => $this->getDefinedTable(Acl\StatusTable::class),
            'planObj' => $this->getDefinedTable(Agri\PlanningTable::class),
			'profiledtls' 		   => $this->getDefinedTable(Agri\ProfileDtlsTable::class)->get(array('profile'=>$this->_id)),
			'groupObj'             => $this->getDefinedTable(Stock\ItemGroupTable::class),
			'itemObj'             => $this->getDefinedTable(Stock\ItemTable::class),
			'locationObj'		=> $this->getDefinedTable(Administration\LocationTable::class),
			'dzongkhagObj' => $this->getDefinedTable(Administration\DistrictTable::class),
		'villageObj' => $this->getDefinedTable(Administration\VillageTable::class),
		'gewogObj' => $this->getDefinedTable(Administration\BlockTable::class),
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
	  
	public function profilelistAction()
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
			'profile' => $this->getDefinedTable(Agri\ProfileTable::class)->getAll(),
			'profiledtls' => $this->getDefinedTable(Agri\ProfileDtlsTable::class)->getAll(),
			'locationObj'        => $this->getDefinedTable(Administration\LocationTable::class),
			'location'        => $this->getDefinedTable(Administration\LocationTable::class)->getAll(),
		    'data' => $data, // Pass selected location to view
			) );
	}
/**
	 * Get Gewog via dzo type
	 */
	public function getgewogAction()
	{		
		$form = $this->getRequest()->getPost();
		$dzoId = $form['dzoId'];
		$block = $this->getDefinedTable(Administration\BlockTable::class)->get(array('district'=>$dzoId));
		
		$gewog = "<option value=''></option>";
		foreach($block as $blocks):
			$gewog.="<option value='".$blocks['id']."'>".$blocks['block']."</option>";
		endforeach;
		
		echo json_encode(array(
				'gewog' => $gewog,
		));
		exit;
	}
	/**
	 * Get Village via Gewog type
	 */
	public function getvillageAction()
	{		
		$form = $this->getRequest()->getPost();
		$gewogId = $form['gewogId'];
		$village_list = $this->getDefinedTable(Administration\VillageTable::class)->get(array('block'=>$gewogId));
		
		$village = "<option value=''></option>";
		foreach($village_list as $village_lists):
			$village.="<option value='".$village_lists['id']."'>".$village_lists['village']."</option>";
		endforeach;
		echo json_encode(array(
				'village' => $village,
		));
		exit;
	}

}