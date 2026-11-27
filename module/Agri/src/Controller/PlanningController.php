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
class PlanningController extends AbstractActionController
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
	public function indexAction()
	{
		$this->init();
		$year ='';
		$month = '';
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getPost();
			
			$year = $form['year'];
			$month = $form['month'];
			
			
			$month = ($month == 0)? date('m'):$month;
			$year = ($year == 0)? date('Y'):$year;
			$data = array(
					'year' => $year,
					'month' => $month,
					
			);
		}else{
			$month = ($month == 0)? date('m'):$month;
			$year = ($year == 0)? date('Y'):$year;
			
			
			$data = array(
					'year' => $year,
					'month' => $month,
					
			);
		}
		$plan_results = $this->getDefinedTable(Agri\PlanningTable::class)->getDateWise('date',$year,$month);
		//$numberword = self::convertNumberToWords(10200);
		//print_r($numberword);exit;
		return new ViewModel(array(
			'plan_results' => $plan_results,
			'statusObj'        => $this->getDefinedTable(Acl\StatusTable::class),
			'minYear' 		   => $this->getDefinedTable(Agri\PlanningTable::class)->getMin('date'),
			'data'             => $data,
			'locationObj'		=> $this->getDefinedTable(Administration\LocationTable::class),
          	'cropObj'=>$this->getDefinedTable(Stock\ItemTable::class),
			'damageObj'=>$this->getDefinedTable(Agri\DamageTypeTable::class),
			'itemObj'             => $this->getDefinedTable(Stock\ItemTable::class),
			'groupObj'             => $this->getDefinedTable(Stock\ItemGroupTable::class),

		) );
	}
	/** 
	 * Add Purchase Order Action
	 */
	public function addplanAction()
	{
		$this->init();
		
		if($this->getRequest()->isPost()){
			$form = $this->getRequest()->getpost();						
    		$date = date('ym',strtotime($form['date']));
			$tmp_SLNo =$date;
						$results = $this->getDefinedTable(Agri\PlanningTable::class)->getMonthlyP($tmp_SLNo);
						if(sizeof($results) < 1 ):
							$next_serial = "0001";
						else:
							$p_no_list = array();
							foreach($results as $result):
								array_push($p_no_list, substr($result['plan_no'], -4));
							endforeach;
							$next_serial = max($p_no_list) + 1;
						endif;
						
						switch(strlen($next_serial)){
							case 1: $next_p_serial = "000".$next_serial; break;
							case 2: $next_p_serial = "00".$next_serial;  break;
							case 3: $next_p_serial = "0".$next_serial;   break;
							default: $next_p_serial = $next_serial;      break;
						}            			
						$plan_no = $tmp_SLNo.$next_p_serial;
			$data = array(
					'plan_no'           => $plan_no, 
					'location'         	=> $form['location'],
					'types'         => $form['types'],
					'crop'          => $form['crop'],
					'date'          => $form['date'], 
					'area'       	=> $form['area'],
					'landpreparation'   => $form['landpreparation'], 
					'uom'     			=> $form['uom'],
					'remarks'           => $form['note'],
					'rate'				=> $form['rate'],
					'planting'			=> $form['planting'],
					'activity'			=> $form['activity'],
					'status' 			=> 2, 
					'author'            => $this->_author,
					'created'           => $this->_created,
					'modified'          => $this->_modified,
			);
			$data   = $this->_safedataObj->rteSafe($data);
			$this->_connection->beginTransaction();
			$result = $this->getDefinedTable(Agri\PlanningTable::class)->save($data);
			if($result > 0){ 
				$pd_date         = $form['pd_date'];
				$manure   = $form['manure'];
				$manure_amt   = $form['manure_amt'];
				$fertilizer      =$form['fertilizer'];
				$fertilizer_amt          = $form['fertilizer_amt'];
				$mulching     = $form['mulching'];
				$weeding         = $form['weeding'];
				$irrigation         = $form['irrigation'];
				$harvest         = $form['harvest'];
				$remarks      = $form['remarks'];
				for ($i = 0; $i < sizeof($pd_date); $i++) {
					// Try to parse the date correctly
					$raw_date = trim($pd_date[$i]);
					$timestamp = strtotime($raw_date);

					if ($timestamp && $timestamp > 0) {
						$clean_pd_date = date('Y-m-d', $timestamp);
					} else {
						// Log the issue and skip this row
						error_log("Skipping invalid pd_date value: " . $raw_date);
						continue;
					}

					$p_details = array(
						'plan'           => $result,
						'pd_date'        => $clean_pd_date,
						'manure'         => $manure[$i],
						'manure_amt'     => $manure_amt[$i],
						'fertilizer'     => $fertilizer[$i],
						'fertilizer_amt' => $fertilizer_amt[$i],
						'mulching'       => $mulching[$i],
						'weeding'        => $weeding[$i],
						'irrigation'     => $irrigation[$i],
						'harvest'        => $harvest[$i],
						'remarks'        => $remarks[$i],
					);

					$p_details = $this->_safedataObj->rteSafe($p_details);
					$this->getDefinedTable(Agri\PlanDetailsTable::class)->save($p_details);
				}
			     

				$this->_connection->commit();
				$this->flashMessenger()->addMessage("success^ Successfully added new Crop Planning :". $plan_no);
				return $this->redirect()->toRoute('planning', array('action' =>'viewplan', 'id' => $result));
			}
			else{
				$this->_connection->rollback();
				$this->flashMessenger()->addMessage("error^ Failed to add new Crop Planning");
				return $this->redirect()->toRoute('addplanning');
			}		
		}			
		return new ViewModel( array(
				//'user_location' => $this->_userloc,
				'suppliers'   	=> $this->getDefinedTable(Accounts\PartyTable::class)->get(array('p.role'=>'1')),
				'activities'  	=> $this->getDefinedTable(Administration\ActivityTable::class)->getAll(),
				'regions'     	=> $this->getDefinedTable(Administration\RegionTable::class)->getAll(),
				'location' 	=> $this->getDefinedTable(Administration\LocationTable::class)->getAll(),
				'item'    	=> $this->getDefinedTable(Stock\ItemTable::class)->getAll(),
				'itemGroup'    	=> $this->getDefinedTable(Stock\ItemGroupTable::class)->get(array('item_class'=>1)),
				'source_locs'	=> $this->getDefinedTable(Administration\UsersTable::class)->getColumn($this->_author,'location'),
				'landpreparation'    	=> $this->getDefinedTable(Agri\LandPreparationTable::class)->getAll(),
				'activity'    	=> $this->getDefinedTable(Agri\ActivityTable::class)->getAll(),
				//'activityObj'    	=> $this->getDefinedTable(Agri\ActivityTable::class),
				'irrigation'    	=> $this->getDefinedTable(Agri\IrrigationTypeTable::class)->getAll(),
				'uomObj'             => $this->getDefinedTable(Stock\UomTable::class)->getAll(),

				
		));		
	}
	public function editplanAction()
	{
		$this->init();
		
		if($this->getRequest()->isPost()){
			$form = $this->getRequest()->getpost();						
    		$date = date('ym',strtotime($form['date']));
			$tmp_SLNo =$date;
						$results = $this->getDefinedTable(Agri\PlanningTable::class)->getMonthlyP($tmp_SLNo);
						if(sizeof($results) < 1 ):
							$next_serial = "0001";
						else:
							$p_no_list = array();
							foreach($results as $result):
								array_push($p_no_list, substr($result['plan_no'], -4));
							endforeach;
							$next_serial = max($p_no_list) + 1;
						endif;
						
						switch(strlen($next_serial)){
							case 1: $next_p_serial = "000".$next_serial; break;
							case 2: $next_p_serial = "00".$next_serial;  break;
							case 3: $next_p_serial = "0".$next_serial;   break;
							default: $next_p_serial = $next_serial;      break;
						}            			
						$plan_no = $tmp_SLNo.$next_p_serial;
			$data = array(
					'location'         => $form['location'],
					'types'         => $form['types'],
					'crop'          => $form['crop'],
					'date'          => $form['date'], 
					'landpreparation'          => $form['landpreparation'], 
					'area'        => $form['area'],
					'uom'     		=> $form['uom'],
					'remarks'              => $form['note'],
					'rate'		=> $form['rate'],
					'planting'		=> $form['planting'],
					'activity'		=> $form['activity'],
					'status' 			=> 2, 
					'author'           => $this->_author,
					'created'          => $this->_created,
					'modified'         => $this->_modified,
			);
			$data   = $this->_safedataObj->rteSafe($data);
			$this->_connection->beginTransaction();
			$result = $this->getDefinedTable(Agri\PlanningTable::class)->save($data);
			if($result > 0){ 
				$pd_date         = $form['pd_date'];
				$manure   = $form['manure'];
				$manure_amt   = $form['manure_amt'];
				$fertilizer      =$form['fertilizer'];
				$fertilizer_amt          = $form['fertilizer_amt'];
				$mulching     = $form['mulching'];
				$weeding         = $form['weeding'];
				$irrigation         = $form['irrigation'];
				$harvest         = $form['harvest'];
				$remarks      = $form['remarks'];
				for($i=0; $i < sizeof($pd_date); $i++):
					$p_details = array(
		      					'plan' => $result,
					     		'pd_date'           => $pd_date[$i],
								'manure'     => $manure[$i],
								'manure_amt'     => $manure_amt[$i],
								'fertilizer'     	=> $fertilizer[$i],
					     		'fertilizer_amt'            => $fertilizer_amt[$i],
					     		'mulching'  	 => $mulching[$i],
					     		'weeding'      	 => $weeding[$i],
								'remarks' 	 	 => $remarks[$i],
					      		'irrigation'    	 => $irrigation[$i],
					      		'harvest'   	 => $harvest[$i],
						);
		     		$p_details   = $this->_safedataObj->rteSafe($p_details);
			     	$this->getDefinedTable(Agri\PlanDetailsTable::class)->save($p_details);				     
				endfor;
				$this->_connection->commit();
				$this->flashMessenger()->addMessage("success^ Successfully added new Crop Planning :". $plan_no);
				return $this->redirect()->toRoute('planning', array('action' =>'viewplan', 'id' => $result));
			}
			else{
				$this->_connection->rollback();
				$this->flashMessenger()->addMessage("error^ Failed to add new Crop Planning");
				return $this->redirect()->toRoute('addplanning');
			}		
		}			
		return new ViewModel( array(
				//'user_location' => $this->_userloc,
				'suppliers'   	=> $this->getDefinedTable(Accounts\PartyTable::class)->get(array('p.role'=>'1')),
				'activities'  	=> $this->getDefinedTable(Administration\ActivityTable::class)->getAll(),
				'regions'     	=> $this->getDefinedTable(Administration\RegionTable::class)->getAll(),
				'locationObj'      => $this->getDefinedTable(Administration\LocationTable::class)->getAll(),
				'item'    	=> $this->getDefinedTable(Stock\ItemTable::class)->getAll(),
				'itemGroup'    	=> $this->getDefinedTable(Stock\ItemGroupTable::class)->get(array('item_class'=>1)),
				//'source_locs'	=> $this->getDefinedTable(Administration\UsersTable::class)->getColumn($this->_author,'location'),
				'planning' 		=> $this->getDefinedTable(Agri\PlanningTable::class)->get($this->_id),
				'activity'    	=> $this->getDefinedTable(Agri\ActivityTable::class)->getAll(),
				'landobj'    	=> $this->getDefinedTable(Agri\LandPreparationTable::class)->getAll(),
				'activityObj'    	=> $this->getDefinedTable(Agri\ActivityTable::class)->getAll(),
				'cropObj'=>$this->getDefinedTable(Stock\ItemTable::class),
				'damageObj'=>$this->getDefinedTable(Agri\DamageTypeTable::class),
				'location' 	=> $this->getDefinedTable(Administration\LocationTable::class),
				
		));			
	}
	

public function editplandtlsAction() {
    $this->init();

    if ($this->getRequest()->isPost()) {
        $form = $this->getRequest()->getPost();

        $ids             = $form['id'] ?? [];
        $pd_date         = $form['pd_date'] ?? [];
        $manure          = $form['manure'] ?? [];
        $manure_amt      = $form['manure_amt'] ?? [];
        $fertilizer      = $form['fertilizer'] ?? [];
        $fertilizer_amt  = $form['fertilizer_amt'] ?? [];
        $mulching        = $form['mulching'] ?? [];
        $weeding         = $form['weeding'] ?? [];
        $irrigation      = $form['irrigation'] ?? [];
        $harvest         = $form['harvest'] ?? [];
        $remarks         = $form['remarks'] ?? [];
        $plan_id         = $form['plan_id'] ?? null;

        if (count($pd_date) === count($manure) && count($manure) === count($manure_amt)) {
    $successfulSaves = 0;

    foreach ($pd_date as $index => $value) {
        $data = array(
            'id'             => $ids[$index] ?? null,
            'plan'           => $plan_id,
            'pd_date'        => $pd_date[$index] ?? null,
            'manure'         => $manure[$index] ?? null,
            'manure_amt'     => $manure_amt[$index] ?? null,
            'fertilizer'     => $fertilizer[$index] ?? null,
            'fertilizer_amt' => $fertilizer_amt[$index] ?? null,
            'mulching'       => $mulching[$index] ?? null,
            'weeding'        => $weeding[$index] ?? null,
            'irrigation'     => $irrigation[$index] ?? null,
            'harvest'        => $harvest[$index] ?? null,
            'remarks'        => $remarks[$index] ?? '',
        );

        $saveResult = $this->getDefinedTable(Agri\PlanDetailsTable::class)->save($data);

        if ($saveResult > 0) {
            $successfulSaves++;
        }
    }

    if ($successfulSaves > 0) {
        $this->flashMessenger()->addMessage("success^ Successfully Updated Planning Details");
        return $this->redirect()->toRoute('planning', ['action' => 'viewplan', 'id' => $form['plan_id']]);
    } else {
        $this->flashMessenger()->addMessage("error^ Failed to update planning details");
        return $this->redirect()->toRoute('planning', ['action' => 'index']);
    }
}

        
    }

    // This part must be outside the POST condition
    $ViewModel = new ViewModel(array(
        'id'       => $this->_id,
        'title'    => 'Edit Planning Details',
        'planning' => $this->getDefinedTable(Agri\PlanningTable::class)->get($this->_id),
        'item'     => $this->getDefinedTable(Stock\ItemTable::class)->getAll(),
        'plandtl'  => $this->getDefinedTable(Agri\PlanDetailsTable::class)->get(['plan' => $this->_id]),
        'iri'      => $this->getDefinedTable(Agri\IrrigationTypeTable::class)->getAll(),
		'location' 	=> $this->getDefinedTable(Administration\LocationTable::class)->getAll(),
    ));

    $ViewModel->setTerminal(false);
    return $ViewModel;
}


	
public function viewplanAction()
{
    $this->init();
    $this->_id = (int) $this->params()->fromRoute('id', 0); // ✅ Ensure ID is set

    $plan = $this->getDefinedTable(Agri\PlanningTable::class)->get($this->_id);

    return new ViewModel([
        'plan'         => $plan,
        'statusObj'    => $this->getDefinedTable(Acl\StatusTable::class),
		'plandtls' 		   => $this->getDefinedTable(Agri\PlanDetailsTable::class)->get(array('plan'=>$this->_id)),
        'groupObj'     => $this->getDefinedTable(Stock\ItemGroupTable::class),
        'itemObj'      => $this->getDefinedTable(Stock\ItemTable::class),
        'locationObj'  => $this->getDefinedTable(Administration\LocationTable::class),
        'activityObj'  => $this->getDefinedTable(Agri\ActivityTable::class),
		'uomObj'             => $this->getDefinedTable(Stock\UomTable::class),
    ]);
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

	public function getuomAction()
	{
		$form = $this->getRequest()->getPost();
		$crop_id = $form['crop_id'];

		$uomId = $this->getDefinedTable(Stock\ItemTable::class)->getColumn ($crop_id, 'uom');
		$uom = $this->getDefinedTable(Stock\UomTable::class)->get($uomId);
		$uomslist = "<option value=''></option>";
		foreach ($uom as $uoms) {
			$uomslist = "<option value='" . $uoms['id'] . "'>" . $uoms['code'] . "</option>";
		}
			echo json_encode(array(
					'uoms' => $uomslist,
			));
			exit;
	}
	
	public function planningreportAction()
{
    $this->init();
    
     // Extract parameters from `_id` (if needed)
	 $array_id = explode("_", $this->_id);
	 $location = (sizeof($array_id) > 1) ? $array_id[1] : '-1';
 
	 if ($this->getRequest()->isPost()) {
		 $form = $this->getRequest()->getPost();
		 $location = $form['location'];
		 $start_date = $form['start_date'];
		 $end_date = $form['end_date'];
		 
	 }else{
		$location ='-1';
		 $start_date =date('Y-m-d');
		 $end_date   = date('Y-m-d');
		 
	 }
	 // Prepare data for fetching report
	 $data = [
		'location' => $location,
		 'start_date' => $start_date,
		 'end_date' => $end_date,
       
    ];
   
    $filteredData = $this->getDefinedTable(Agri\PlanningTable::class)->getReport($data, $start_date, $end_date);
	//echo'<pre>';print_r($filteredData);exit;

    return new ViewModel([
        'title' => 'Report',
		'data' => $data,
		'paginator' => $this->getDefinedTable(Agri\PlanningTable::class)->getReport($data, $start_date, $end_date),
		'location' 	=> $this->getDefinedTable(Administration\LocationTable::class)->getAll(),
        'locationObj' => $this->getDefinedTable(Administration\LocationTable::class),
		'cropObj'=>$this->getDefinedTable(Stock\ItemTable::class),
		
		
		
    
     ]);
}
}