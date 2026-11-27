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
class PproductionController extends AbstractActionController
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
		//echo'<pre>';print_r($data);exit;
		$production_results = $this->getDefinedTable(Agri\PostProductionTable::class)->getDateWise('date',$year,$month);
		//$numberword = self::convertNumberToWords(10200);
		//print_r($numberword);exit;
		return new ViewModel(array(
			'production_results' => $production_results,
			'statusObj'        => $this->getDefinedTable(Acl\StatusTable::class),
			'minYear' 		   => $this->getDefinedTable(Agri\ProductionTable::class)->getMin('date'),
			'data'             => $data,
			'locationObj'		=> $this->getDefinedTable(Administration\LocationTable::class),
			'cropObj'=>$this->getDefinedTable(Stock\ItemTable::class),
			'damageObj'=>$this->getDefinedTable(Agri\DamageTypeTable::class),
		) );
	}
	/** 
	 * Add Purchase Order Action
	 */
	public function addpostproductionAction()
	{
		$this->init();
		
		if($this->getRequest()->isPost()){
			$form = $this->getRequest()->getpost();						
    		$date = date('ym',strtotime($form['date']));
			$tmp_SLNo =$date;
						$results = $this->getDefinedTable(Agri\ProductionTable::class)->getMonthlyP($tmp_SLNo);
						if(sizeof($results) < 1 ):
							$next_serial = "0001";
						else:
							$p_no_list = array();
							foreach($results as $result):
								array_push($p_no_list, substr($result['product_no'], -4));
							endforeach;
							$next_serial = max($p_no_list) + 1;
						endif;
						
						switch(strlen($next_serial)){
							case 1: $next_p_serial = "000".$next_serial; break;
							case 2: $next_p_serial = "00".$next_serial;  break;
							case 3: $next_p_serial = "0".$next_serial;   break;
							default: $next_p_serial = $next_serial;      break;
						}            			
						$product_no = $tmp_SLNo.$next_p_serial;
			$data = array(
					'pproduct_no'            => $product_no, 
					'production'         => $form['product'],
					'location'         => $form['location'],
					'harvesting'         => $form['harvesting'],
					'crop'          => $form['crop'],
					'date'          => $form['date'], 
					'cleaning'        => $form['cleaning'],
					'remarks'              => $form['remarks'],
					'grading'		=> $form['grading'],
					'processing'		=> $form['processing'],
					'packaging'		=> $form['packaging'],
					'pckmethod'		=> $form['pckmethod'],
					'storage'		=> $form['storage'],
					'quantity'		=> $form['quantity'],
					'damagequantity'=> $form['damagequantity'],
					'other'=> $form['other'],
					'damage'		=> $form['damage'],
					'marketing'		=> $form['marketing'],
					'status' 			=> 2, 
					'author'           => $this->_author,
					'created'          => $this->_created,
					'modified'         => $this->_modified,
			);
			$data   = $this->_safedataObj->rteSafe($data);
			$result = $this->getDefinedTable(Agri\PostProductionTable::class)->save($data);
			if($result > 0){ 
				$this->flashMessenger()->addMessage("success^ Successfully added new Crop Post Production :". $product_no);
				return $this->redirect()->toRoute('pproduction', array('action' =>'viewpostproduct', 'id' => $result));
			}
			else{
				$this->flashMessenger()->addMessage("error^ Failed to add new Crop Production");
				return $this->redirect()->toRoute('addpproduction');
			}		
		}
        $source_locs	=$this->getDefinedTable(Administration\UsersTable::class)->getColumn($this->_author,'location');			
		return new ViewModel( array(
				//'user_location' => $this->_userloc,
				'suppliers'   	=> $this->getDefinedTable(Accounts\PartyTable::class)->get(array('p.role'=>'1')),
				'damage'  	=> $this->getDefinedTable(Agri\DamageTypeTable::class)->getAll(),
				'regions'     	=> $this->getDefinedTable(Administration\RegionTable::class)->getAll(),
				'location' 	=> $this->getDefinedTable(Administration\LocationTable::class)->getAll(),
				'item'    	=> $this->getDefinedTable(Stock\ItemTable::class)->getAll(),
				'itemGroup'    	=> $this->getDefinedTable(Stock\ItemGroupTable::class)->get(array('item_class'=>1)),
				'source_locs'	=> $source_locs,
                'product'	=> $this->getDefinedTable(Agri\ProductionTable::class)->get(array('status'=>4)),
				'method'    	=> $this->getDefinedTable(Agri\MethodTable::class)->getAll(),
				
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
					'plan_no'            => $plan_no, 
					'location'         => $form['location'],
					'types'         => $form['types'],
					'crop'          => $form['crop'],
					'date'          => $form['date'], 
					'area'        => $form['area'],
					'uom'     		=> $form['uom'],
					'remarks'              => $form['note'],
					'rate'		=> $form['rate'],
					'planting'		=> $form['planting'],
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
				'location' 	=> $this->getDefinedTable(Administration\LocationTable::class)->getAll(),
				'item'    	=> $this->getDefinedTable(Stock\ItemTable::class)->getAll(),
				'itemGroup'    	=> $this->getDefinedTable(Stock\ItemGroupTable::class)->get(array('item_class'=>1)),
				'source_locs'	=> $this->getDefinedTable(Administration\UsersTable::class)->getColumn($this->_author,'location'),
				
		));			
	}
	public function viewproductAction()
	{
		$this->init();
		return new ViewModel(array(
			'product' => $this->getDefinedTable(Agri\ProductionTable::class)->get($this->_id),
			'statusObj'        => $this->getDefinedTable(Acl\StatusTable::class),
            'planObj' => $this->getDefinedTable(Agri\PlanningTable::class),
			'productdtls' 		   => $this->getDefinedTable(Agri\ProductDetailsTable::class)->get(array('product'=>$this->_id)),
			'groupObj'             => $this->getDefinedTable(Stock\ItemGroupTable::class),
			'itemObj'             => $this->getDefinedTable(Stock\ItemTable::class),
			'locationObj'		=> $this->getDefinedTable(Administration\LocationTable::class),
			'damageObj'=>$this->getDefinedTable(Agri\DamageTypeTable::class),
		) );
	}
	public function getproductAction()
	{
		$form = $this->getRequest()->getPost();
		$location = $form['location'];
		
		$product = $this->getDefinedTable(Agri\ProductionTable::class)->get(array('location'=>$location));	
		//print_r($item);exit;
		$productlist ="<option value=''>Select</option>";
		foreach($product as $row):
			$productlist .="<option value='".$row['id']."'>".$row['product_no']."</option>";
		endforeach;
			echo json_encode(array(
					'products'	=> $productlist,
			));
			exit;
	}
		/**
	 *  Edit Block action
	 */
	
	public function commitpproductAction()
	{
			$this->init();
			$data = array(	
				'id'           				=> $this->_id,
				'status'       				=> 4,
				'modified'     				=> $this->_modified,
			);
			$data = $this->_safedataObj->rteSafe($data);
			$result = $this->getDefinedTable(Agri\PostProductionTable::class)->save($data);	
			if($result):
			foreach($this->getDefinedTable(Agri\PostProductionTable::class)->get($result) as $pro);
			
					foreach($this->getDefinedTable(Stock\OpeningStockDtlsTable::class)->get(array('location'=>$pro['location'],'item'=>$pro['crop'])) as $sd);
					$stock=array(
						'id'=> $sd['id'],
						'quantity'=> $sd['quantity']+$pro['quantity'],
						'modified'     				=> $this->_modified,
					);
					//print_r($stock);exit;
					$result1 = $this->getDefinedTable(Stock\OpeningStockDtlsTable::class)->save($stock);
				$this->flashMessenger()->addMessage("success^ Successfully Commited Crop Production.");
			else:
				$this->flashMessenger()->addMessage("error^ Failed to Commit Crop Production.");
			endif;
			return $this->redirect()->toRoute('pproduction', array('action' =>'index','id'=>$this->_id));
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
    /** 
	 * Add Production Details Action
	 */
	public function addproductdtlsAction()
	{
		$this->init();
		
		if($this->getRequest()->isPost()){
			$form = $this->getRequest()->getpost();						
			$data = array(
                    'product'               => $form['product_id'],
					'pd_date'               => $form['pd_date'],
					'manure'                => $form['manure'],
					'manure_amt'            => $form['manure_amt'],
					'fertilizer'            => $form['fertilizer'],
                    'fertilizer_amt'		=> $form['fertilizer_amt'],
                    'mulching'              => $form['mulching'],
                    'pest'                  => $form['pest'],
                    'weeding'               => $form['weeding'],
                    'harvest'               => $form['harvest'],
                    'irrigation'            => $form['irrigation'],
					'remarks'               => $form['remarks'],
					// 'status' 			=> 2, 
					// 'author'           => $this->_author,
					// 'created'          => $this->_created,
					// 'modified'         => $this->_modified,
			);
			$data   = $this->_safedataObj->rteSafe($data);
			$result = $this->getDefinedTable(Agri\ProductDetailsTable::class)->save($data);
			if($result > 0){ 
				$this->flashMessenger()->addMessage("success^ Successfully added new Target :");
				return $this->redirect()->toRoute('production', array('action' =>'viewproduct','id'=>$form['product_id']));
			}
			else{
				$this->flashMessenger()->addMessage("error^ Failed to add new Target");
				return $this->redirect()->toRout('production', array('action' =>'viewproduct','id'=>$form['product_id']));
			}		
		}		
		$ViewModel = new ViewModel([
			'title' => 'Add Product Details',
            'product_id'    => $this->_id,
			'item' 	=> $this->getDefinedTable(Stock\ItemTable::class)->getAll(),
	]);
	$ViewModel->setTerminal(True);
	return $ViewModel;	 
	}
    /** 
	 * Eidt Production Details Action
	 */
	public function editproductdtlsAction()
	{
		$this->init();
		
		if($this->getRequest()->isPost()){
			$form = $this->getRequest()->getpost();						
			$data = array(
                    'id'                    => $this->_id, 
					'pd_date'               => $form['pd_date'],
					'manure'                => $form['manure'],
					'manure_amt'            => $form['manure_amt'],
					'fertilizer'            => $form['fertilizer'],
                    'fertilizer_amt'		=> $form['fertilizer_amt'],
                    'mulching'              => $form['mulching'],
                    'pest'                  => $form['pest'],
                    'weeding'               => $form['weeding'],
                    'harvest'               => $form['harvest'],
                    'irrigation'            => $form['irrigation'],
					'remarks'               => $form['remarks'],
					// 'status' 			=> 2, 
					// 'author'           => $this->_author,
					// 'created'          => $this->_created,
					// 'modified'         => $this->_modified,
			);
			$data   = $this->_safedataObj->rteSafe($data);
			$result = $this->getDefinedTable(Agri\ProductDetailsTable::class)->save($data);
			if($result > 0){ 
				$this->flashMessenger()->addMessage("success^ Successfully added new Target :");
				return $this->redirect()->toRoute('production', array('action' =>'viewproduct','id'=>$form['product_id']));
			}
			else{
				$this->flashMessenger()->addMessage("error^ Failed to add new Target");
				return $this->redirect()->toRout('production', array('action' =>'viewproduct','id'=>$form['product_id']));
			}		
		}		
		$ViewModel = new ViewModel([
			'title' => 'Edit Product Details',
            'productdtls'    => $this->getDefinedTable(Agri\ProductDetailsTable::class)->get($this->_id),
			'item' 	=> $this->getDefinedTable(Stock\ItemTable::class)->getAll(),
	]);
	$ViewModel->setTerminal(True);
	return $ViewModel;	 
	}
	public function getcropAction()
	{
		$form = $this->getRequest()->getPost();
		$product_id = $form['product_id'];
		$product = $this->getDefinedTable(Agri\ProductionTable::class)->get($product_id);
        $selectedItemId = $product[0]['crop'];
		$item = $this->getDefinedTable(Stock\ItemTable::class)->get($selectedItemId);
		$itemop = "<option value=''></option>";
		foreach($product as $products);
		$crop = $this->getDefinedTable(Stock\ItemTable::class)->get($products['crop']);
		foreach($crop as $crops):
			$selected = ($crops['id'] == $selectedItemId) ? "selected" : "";
        $itemop .= "<option value='" . $crops['id'] . "' $selected>" . $crops['name'] . "</option>";
		endforeach;
			echo json_encode(array(
					'crops' => $itemop,
			));
			exit;
	}


	public function viewpostproductAction()
	{
		$this->init();
		return new ViewModel(array(
			'pproduction' => $this->getDefinedTable(Agri\PostProductionTable::class)->get($this->_id),
			'statusObj'        => $this->getDefinedTable(Acl\StatusTable::class),
            'planObj' => $this->getDefinedTable(Agri\PlanningTable::class),
			'profiledtls' 		   => $this->getDefinedTable(Agri\ProfileDtlsTable::class)->get(array('profile'=>$this->_id)),
			'groupObj'             => $this->getDefinedTable(Stock\ItemGroupTable::class),
			'itemObj'             => $this->getDefinedTable(Stock\ItemTable::class),
			'locationObj'		=> $this->getDefinedTable(Administration\LocationTable::class),
			'methodObj'		=> $this->getDefinedTable(Agri\MethodTable::class),
			'damageObj'=>$this->getDefinedTable(Agri\DamageTypeTable::class),
		) );
	}

	public function editpostproductionAction()
{
    $this->init();
    
    if($this->getRequest()->isPost()){
        $form = $this->getRequest()->getPost();                      
        
        $data = array(
            'id'                    => $this->_id, 
            'pproduct_no'            => $product_no, 
            'production'             => $form['production'],
            'harvesting'             => $form['harvesting'],
            'crop'                   => $form['crop'],
            'date'                   => $form['date'], 
            'cleaning'               => $form['cleaning'],
            'remarks'                => $form['remarks'],
            'grading'                => $form['grading'],
            'processing'             => $form['processing'],
            'packaging'              => $form['packaging'],
            'storage'                => $form['storage'],
            'quantity'               => $form['quantity'],
            'damage'                 => $form['damage'],
            'marketing'              => $form['marketing'],
            'status'                 => 2, 
            'author'                 => $this->_author,
            'created'                => $this->_created,
            'modified'               => $this->_modified,
        );

        // Sanitize data
        $data = $this->_safedataObj->rteSafe($data);

        // Save the data to the database
        $result = $this->getDefinedTable(Agri\PostProductionTable::class)->save($data);

        if($result > 0){ 
            $this->flashMessenger()->addMessage("success^ Successfully updated profile");
            return $this->redirect()->toRoute('pproduction', array('action' =>'viewpostproduct'));
        } else {
            $this->flashMessenger()->addMessage("error^ Failed to update profile");
            return $this->redirect()->toRoute('pproduction', array('action' =>'index'));
        }      
    }    
    
    // Passing data to view
    $ViewModel = new ViewModel([
        'title' => 'Edit Product Details',
        'productdtls' => $this->getDefinedTable(Agri\ProductDetailsTable::class)->get($this->_id),
        'pproduct' => $this->getDefinedTable(Agri\PostProductionTable::class)->get($this->_id),
        'item' => $this->getDefinedTable(Stock\ItemTable::class)->getAll(),
    ]);
    
    $ViewModel->setTerminal(false);
    return $ViewModel; 
}

}


