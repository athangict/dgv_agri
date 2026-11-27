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

class ProcessingController extends AbstractActionController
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
public function processingAction()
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
        'processing' => $this->getDefinedTable(Livestock\ProcessingTable::class)->getDateWise($data), // Filtered data
        'locationObj' => $this->getDefinedTable(Administration\LocationTable::class),
        'location' => $this->getDefinedTable(Administration\LocationTable::class)->getAll(),
		'itemObj' => $this->getDefinedTable(Stock\ItemTable::class),
        'data' => $data, // Pass selected location to view
    ));
}
	/** 
	 * Add Purchase Order Action
	 */
	public function addprocessingAction()
	{
		$this->init();
		$admin_locs = $this->getDefinedTable(Administration\UsersTable::class)->getColumn($this->_author,'admin_location');
		$admin_loc_array = explode(',',$admin_locs);
			$source_locs = $this->getDefinedTable(Administration\UsersTable::class)->getColumn($this->_author,'location');
		if($this->getRequest()->isPost()){
			$form = $this->getRequest()->getpost();						
			$data = array(
					'location'         => $form['location'],
					'date'          => $form['date'], 
					'remarks'              => $form['remarks'],
					'item'          => $form['item'],
					'quantity'          => $form['quantity'],
					'processed'          => $form['processed'],
					'pquantity'          => $form['pquantity'],
					'processed_date'          => $form['processed_date'],
					'remarks' 			=>  $form['remarks'],
					'status' =>  2,
			);
			$data   = $this->_safedataObj->rteSafe($data);
			$result = $this->getDefinedTable(Livestock\ProcessingTable::class)->save($data);
			if($result > 0){ 
				$this->flashMessenger()->addMessage("success^ Successfully added new Processing :");
				return $this->redirect()->toRoute('processing', array('action' =>'processing', 'id' => $result));
			}
			else{
				$this->flashMessenger()->addMessage("error^ Failed to add new Processing");
				return $this->redirect()->toRoute('processing', array('action' =>'processing'));
			}		
		}		
		return new ViewModel( array(
				
				//'item'    	=> $this->getDefinedTable(Stock\ItemTable::class)->get(array('item_group'=>[75])),
				'processed'    	=> $this->getDefinedTable(Stock\ItemTable::class)->get(array('item_group'=>[84])),
							
				'stockObj' 	=> $this->getDefinedTable(Stock\OpeningStockDtlsTable::class)->getAll(),
             	'location' 	=> $this->getDefinedTable(Administration\LocationTable::class)->getAll(),
				'locationObj'   => $this->getDefinedTable(Administration\LocationTable::class),
				'employees' 	=> $this->getDefinedTable(Administration\UsersTable::class)->get($this->_author),
				'admin_location' => $admin_loc_array,
				'source_locs'=>$source_locs,
				'group'			=> $this->getDefinedTable(Stock\OpeningStockTable::class),
				'itemgroups' => $this->getDefinedTable(Stock\ItemGroupTable::class)->get(['id' => 75]),
				'itemObj' => $this->getDefinedTable(Stock\ItemTable::class),
				'uomObj'	  => $this->getDefinedTable(Stock\UomTable::class),
				'accountObj' => $this->getDefinedTable(Accounts\BankaccountTable::class),
				'cashObj' => $this->getDefinedTable(Accounts\CashaccountTable::class),
		));		 
	}
	public function editprocessingAction()
	{
		$this->init();
		
		if($this->getRequest()->isPost()){
			$form = $this->getRequest()->getpost();						
			$data = array(
                    'id'               => $this->_id,
					'date'          => $form['date'], 
					'equipment'          => $form['equipment'],
					'first_use_date'          => $form['first_use_date'],
					'total_number'          => $form['total_number'],
					'cost'        => $form['cost'],
					'purchasesupport'              => $form['purchasesupport'],
					'remarks' 			=>  $form['remarks'],
			);
			$data   = $this->_safedataObj->rteSafe($data);
			
			$result = $this->getDefinedTable(Livestock\ProcessingTable::class)->save($data);
			if($result > 0){ 
				$this->flashMessenger()->addMessage("success^ Successfully added edit processing");
				return $this->redirect()->toRoute('processing', array('action' =>'processing'));
			}
			else{
				$this->flashMessenger()->addMessage("error^ Failed to add edit processing");
				return $this->redirect()->toRoute('processing');
			}		
		}			
		$ViewModel = new ViewModel([
			'title' => 'Edit Breed',
			'processing' 	=> $this->getDefinedTable(Livestock\ProcessingTable::class)->get($this->_id),
			'itemObj' => $this->getDefinedTable(Stock\ItemTable::class),
				'processedObj'    	=> $this->getDefinedTable(Stock\ItemTable::class),
	]);
	$ViewModel->setTerminal(false);
	return $ViewModel;
	}
	public function viewprocessingAction()
	{
		$this->init();
		$processing = $this->getDefinedTable(Livestock\ProcessingTable::class)->get($this->_id);
		return new ViewModel(array(
			'processing' => $processing,
			'locationObj' 	=> $this->getDefinedTable(Administration\LocationTable::class),
			'itemObj' => $this->getDefinedTable(Stock\ItemTable::class),
				'processedObj'    	=> $this->getDefinedTable(Stock\ItemTable::class),
			
		) );
	}
		/**
	 * commit Action
	 * 
	 */
public function commitprocessAction()
{
    $this->init();
   $process=$this->getDefinedTable(Livestock\ProcessingTable::class)->get($this->_id);
   foreach($process as $procrow);
   //print_r($procrow);exit;
   $this->_connection->beginTransaction();
   $dataprocess= array(
		'id' => $this->_id,
		'status' => 4, // Assuming 4 is the status for completed
	);

	$dataprocess = $this->_safedataObj->rteSafe($dataprocess);
	$saveStatus = $this->getDefinedTable(Livestock\ProcessingTable::class)->save($dataprocess);

	if ($saveStatus) {
		// If the process is successfully marked as completed, you can add any additional logic here
		$stockdetailsrm= $this->getDefinedTable(Stock\OpeningStockDtlsTable::class)->get(['item' => $procrow['item'], 'location' => $procrow['location']]);
		foreach ($stockdetailsrm as $stock) {
			if (is_numeric($stock['quantity'])) {
				$updated_quantity = $stock['quantity'] - $procrow['quantity'];
				$stock_data = [
					'id' => $stock['id'],
					'quantity' => $updated_quantity,
					'modified' => $this->_modified,
					'author' => $this->_author,
				];
				$stock_data = $this->_safedataObj->rteSafe($stock_data);
				$this->getDefinedTable(Stock\OpeningStockDtlsTable::class)->save($stock_data);
			}
		}
		$stockdetailsp = $this->getDefinedTable(Stock\OpeningStockDtlsTable::class)->get(['item' => $procrow['processed'], 'location' => $procrow['location']]);
		foreach ($stockdetailsp as $stockp) {
			if (is_numeric($stockp['quantity'])) {
				$updated_quantity = $stockp['quantity'] + $procrow['pquantity'];
				$stock_data = [
					'id' => $stockp['id'],
					'quantity' => $updated_quantity,
					'modified' => $this->_modified,
					'author' => $this->_author,
				];
				$stock_data = $this->_safedataObj->rteSafe($stock_data);
				$this->getDefinedTable(Stock\OpeningStockDtlsTable::class)->save($stock_data);
			}
		}
			$this->_connection->commit();
		$this->flashMessenger()->addMessage("success^ Process marked as completed for item ID: {$this->_id}");
		return $this->redirect()->toRoute('processing', ['action' => 'viewprocessing', 'id' => $this->_id]);
		
	}
	else{
		$this->_connection->rollback();
		$this->flashMessenger()->addMessage("error^ Failed to mark process as completed for item ID: {$this->_id}");
		return $this->redirect()->toRoute('processing', ['action' => 'viewprocessing', 'id' => $this->_id]);
	}
}


public function getstockqtyAction()
{
    $form = $this->getRequest()->getPost();
    $name = isset($form['name']) ? $form['item'] : null;

    $quantity = 0;
    $valid = false;

    if ($name) {
        $itemGroup = $this->getDefinedTable(Stock\ItemTable::class)->getColumn($name, 'item_group');

        if ($itemGroup == 75) {
            $valid = true;
            $stockDetails = $this->getDefinedTable(Stock\OpeningStockDtlsTable::class)->get(['name' => $item]);

            foreach ($stockDetails as $stock) {
                $quantity += floatval($stock['quantity']);
            }
        }
    }

    echo json_encode([
        'quantity' => number_format($quantity, 2),
        'valid' => $valid
    ]);
    exit;
	
}




// public function getstockqtysAction()
// 	{
// 		$form = $this->getRequest()->getPost();
// 		$raw_id = $form['raw_id'];

// 		$stockId = $this->getDefinedTable(Stock\ItemTable::class)->getColumn($raw_id, 'name');
// 		$stock = $this->getDefinedTable(Stock\OpeningStockTable::class)->get($stockId);
// 		$stockslist = "<option value=''></option>";
// 		foreach ($stock as $stocks) {
// 			$stockslist .= "<option value='" . $stocks['id'] . "'>" . $stocks['quantity'] . "</option>";
// 		}
// 			echo json_encode(array(
// 					'stock_qtys' => $stockslist,
// 			));
// 			exit;
// 	}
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
	public function getItemChangeAction()
	{
		//echo("Hello");
		$form = $this->getRequest()->getPost();
		$locationId = $form['locationId'];
		$subgroup = $form['item_subgroup'];

		$itemOptions = "<option value='-1'>All</option>";
		if($locationId==-1){
			$itemlist = $this->getDefinedTable(Stock\ItemTable::class)->get(array('item_group'=>$subgroup));
		}
		else{
		$itemlist = $this->getDefinedTable(Stock\OpeningStockDtlsTable::class)->getitems(array('osd.location'=>$locationId,'i.item_group'=>$subgroup));
		}
		//echo($itemlist);
		foreach($itemlist as $item):
			$itemOptions .= "<option value='".$item['id']."'>".$item['name']."</option>";
		endforeach;

		echo json_encode(array(
			'items' => $itemOptions,
		));
		exit;
	}
	/**
	 * getrate - Get rate based on item and location
	 * **/
	public function getrateAction()
	{
		$form = $this->getRequest()->getPost();
		$item =$form['item'];
		$location=$form['location'];
		//console.log($location);
		$itemdetails = $this->getDefinedTable(Stock\OpeningStockDtlsTable::class)->get(array('item'=>$item,'location'=>$location));
		foreach($itemdetails as $items):
		$itemgroup=$this->getDefinedTable(Stock\ItemTable::class)->getColumn($items['item'],'item_group');
		if($itemgroup==67){
			$rate=$items['cost_price'];
		}
		else{
		$rate=$items['selling_price'];
		}
			$quantity=$items['quantity'];
			$cost_price=$items['cost_price'];
			
		endforeach;
		echo json_encode(array(
			'rate' => $rate,
			'quantity' => $quantity,
			'cost_price' => $cost_price,
		));
		exit;
	}
/**
	 * getcustomer - Get customer based on credit and advance
	 * **/
	public function getcustomerAction()
	{
		$form = $this->getRequest()->getPost();
		$id =$form['id'];
		if($id=="y"){
			$customer_list = $this->getDefinedTable(Accounts\PartyTable::class)->get(array('p.role'=>[11,15],'p.location'=>282));
		}
		 else if($id=="1"){
			$customer_list = $this->getDefinedTable(Accounts\PartyTable::class)->get(array('p.role'=>[6,8,9,10]));
		}
		$customer = "<option value='-1'>None</option>";
		foreach($customer_list as $customer_lists):
			$customer .= "<option value='".$customer_lists['id']."'>".$customer_lists['name']."</option>";
		endforeach;
		echo json_encode(array(
			'customer' => $customer,
		));
		exit;
	}
	/**
	 * getitem - Get item based on location
	 * **/


	/**
	 * getacount - Get item based on location
	 * **/
	public function getBCAccountAction()
	{
		$form = $this->getRequest()->getPost();
		$payment =$form['paymentId'];
		$location=$form['location'];
		if($payment==1){
			$accountlist= $this->getDefinedTable(Accounts\CashaccountTable::class)->get(array('ca.location'=>[$location]));
		}
		else{
			$accountlist= $this->getDefinedTable(Accounts\BankaccountTable::class)->get(array('ba.location'=>[$location]));	
		
		}
		$acc = "<option value='-1'>None</option>";
		foreach($accountlist as $accountlists):
			if($payment==1){
			$acc.="<option value='".$accountlists['id']."'>".$accountlists['cash_account_name']."</option>";
			}
			elseif($payment==2){
				$acc.="<option value='".$accountlists['id']."'>".$accountlists['code'].'-'.$accountlists['account']."</option>";
			}
			else{
				$acc = "<option value='0'>Select</option>";
			}
		endforeach;
		echo json_encode(array(
				'account' => $acc,
		));
		exit;
	}
	/**
	 * getacount - Get item based on location
	 * **/
	public function getUsersAction()
	{
		$form = $this->getRequest()->getPost();
		$location=$form['locationId'];
		$users= $this->getDefinedTable(Administration\UsersTable::class)->get(array('location'=>$location));	
		
		$userlist = "<option value='-1'>All</option>";
		foreach($users as $users):
			$userlist.="<option value='".$users['id']."'>".$users['name']."</option>";
		endforeach;
		echo json_encode(array(
				'users' => $userlist,
		));
		exit;
	}
	/**
	 * getitemsubgroup - Get item based on item class
	 * **/
	public function getItemgroupAction()
	{
		$form = $this->getRequest()->getPost();
		$itemclass=$form['item_class'];
		$itemgroup= $this->getDefinedTable(Stock\ItemGroupTable::class)->get(array('item_class'=>$itemclass));	
		
		$group = "<option value='-1'>All</option>";
		foreach($itemgroup as $itemgroup):
			$group.="<option value='".$itemgroup['id']."'>".$itemgroup['item_group']."</option>";
		endforeach;
		echo json_encode(array(
				'subgroup' => $group,
		));
		exit;
	}




}


