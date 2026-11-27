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
class ProductqualityController extends AbstractActionController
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
		$production_results = $this->getDefinedTable(Agri\ProductQualityTable::class)->getDateWise('date',$year,$month);
		//$numberword = self::convertNumberToWords(10200);
		//print_r($numberword);exit;
		return new ViewModel(array(
			'production_results' => $production_results,
			'statusObj'        => $this->getDefinedTable(Acl\StatusTable::class),
			'minYear' 		   => $this->getDefinedTable(Agri\ProductionTable::class)->getMin('date'),
			'data'             => $data,
			'locationObj'		=> $this->getDefinedTable(Administration\LocationTable::class),
			'cropObj'=>$this->getDefinedTable(Stock\ItemTable::class),
			'productObj'		=> $this->getDefinedTable(Agri\ProductionTable::class),
			'pproductionObj'		=> $this->getDefinedTable(Agri\PostProductionTable::class),
		) );
	}
	/** 
	 * Add Purchase Order Action
	 */
	public function addproductqAction()
	{
		$this->init();
		
		if($this->getRequest()->isPost()){
			$form = $this->getRequest()->getpost();						
    		$date = date('ym',strtotime($form['date']));
			$tmp_SLNo =$date;
						$results = $this->getDefinedTable(Agri\ProductQualityTable::class)->getMonthlyP($tmp_SLNo);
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
					'productq_no'            => $product_no, 
					'product'         => $form['product'],
					'crop'          => $form['crop'],
					'date'          => $form['date'], 
					'location'         => $form['location'],
					'size'          => $form['size'], 
					'color'          => $form['color'], 
					'quantity'          => $form['quantity'], 
					'field_quality'        => $form['field_quality'],
					'remarks'              => $form['remarks'],
					'harvested_quality'		=> $form['harvested_quality'],
					'status' 			=> 2, 
					'author'           => $this->_author,
					'created'          => $this->_created,
					'modified'         => $this->_modified,
			);
			$data   = $this->_safedataObj->rteSafe($data);
			$result = $this->getDefinedTable(Agri\ProductQualityTable::class)->save($data);
			if($result > 0){ 
				$this->flashMessenger()->addMessage("success^ Successfully added new Crop Product Quality :". $product_no);
				return $this->redirect()->toRoute('productq', array('action' =>'viewproductq','id'=>$result));
			}
			else{
				$this->flashMessenger()->addMessage("error^ Failed to add new Crop Production");
				return $this->redirect()->toRoute('index');
			}		
		}
        $source_locs	=$this->getDefinedTable(Administration\UsersTable::class)->getColumn($this->_author,'location');		
		$ViewModel = new ViewModel([
			'title' => 'Add New Farm',
				'activities'  	=> $this->getDefinedTable(Administration\ActivityTable::class)->getAll(),
				'regions'     	=> $this->getDefinedTable(Administration\RegionTable::class)->getAll(),
				'location' 	=> $this->getDefinedTable(Administration\LocationTable::class)->getAll(),
				'item'    	=> $this->getDefinedTable(Stock\ItemTable::class)->getAll(),
				'itemGroup'    	=> $this->getDefinedTable(Stock\ItemGroupTable::class)->get(array('item_class'=>1)),
				'source_locs'	=> $source_locs,
                'product'	=> $this->getDefinedTable(Agri\ProductionTable::class)->get(array('status'=>4)),
                'pproduct'	=> $this->getDefinedTable(Agri\PostProductionTable::class)->get(array('status'=>4)),
	]);
	$ViewModel->setTerminal(True);
	return $ViewModel;	 	
	}
	public function editproductqAction()
	{
		$this->init();
		
		if($this->getRequest()->isPost()){
			$form = $this->getRequest()->getpost();		
			$data = array(
				'id'			=> $this->_id, 
				'product'         => $form['product'],
				'crop'          => $form['crop'],
				'date'          => $form['date'], 
				'size'          => $form['size'], 
				'color'          => $form['color'], 
				'quantity'          => $form['quantity'], 
				'field_quality'        => $form['field_quality'],
				'remarks'              => $form['note'],
				'harvested_quality'		=> $form['harvested_quality'],
				'status' 			=> 2, 
				'author'           => $this->_author,
				'created'          => $this->_created,
				'modified'         => $this->_modified,
		);
		$data   = $this->_safedataObj->rteSafe($data);
		$result = $this->getDefinedTable(Agri\ProductQualityTable::class)->save($data);
		if($result > 0){ 
			$this->flashMessenger()->addMessage("success^ Successfully added new Crop Product Quality :". $product_no);
			return $this->redirect()->toRoute('productq', array('action' =>'index'));
		}
		else{
			$this->flashMessenger()->addMessage("error^ Failed to add new Crop Production");
			return $this->redirect()->toRoute('index');
		}		
	}
	$source_locs	=$this->getDefinedTable(Administration\UsersTable::class)->getColumn($this->_author,'location');		
	$ViewModel = new ViewModel([
		'title' => 'Edit Product Quality',
			'activities'  	=> $this->getDefinedTable(Administration\ActivityTable::class)->getAll(),
			'regions'     	=> $this->getDefinedTable(Administration\RegionTable::class)->getAll(),
			'location' 	=> $this->getDefinedTable(Administration\LocationTable::class)->getAll(),
			'item'    	=> $this->getDefinedTable(Stock\ItemTable::class)->getAll(),
			'itemGroup'    	=> $this->getDefinedTable(Stock\ItemGroupTable::class)->get(array('item_class'=>1)),
			'source_locs'	=> $source_locs,
			'product'	=> $this->getDefinedTable(Agri\ProductionTable::class)->get(array('status'=>4)),
			'productq' => $this->getDefinedTable(Agri\ProductQualityTable::class)->get($this->_id),
]);
$ViewModel->setTerminal(True);
return $ViewModel;	 	
	}
	public function viewproductqAction()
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
			'productq' => $this->getDefinedTable(Agri\ProductQualityTable::class)->get($this->_id),
		) );
	}
		/**
	 * Commit product Quality action
	 */
	public function commitproductqAction()
	{
		$this->init();
			$data = array(	
				'id'           				=> $this->_id,
				'status'       				=> 4,
				'modified'     				=> $this->_modified,
			);
			$data = $this->_safedataObj->rteSafe($data);
			$result = $this->getDefinedTable(Agri\ProductQualityTable::class)->save($data);	
			if($result):
				$this->flashMessenger()->addMessage("success^ Successfully Commited Crop Product Quality.");
			else:
				$this->flashMessenger()->addMessage("error^ Failed to Commit Crop Product Quality.");
			endif;
			return $this->redirect()->toRoute('productq', array('action' =>'viewproductq','id'=>$this->_id));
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
		$product = $this->getDefinedTable(Agri\PostProductionTable::class)->get($product_id);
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
	
}


