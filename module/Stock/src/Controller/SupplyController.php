<?php
namespace Stock\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\View\Model\ViewModel;
use Laminas\Db\TableGateway\TableGateway;
use Laminas\Authentication\AuthenticationService;
use DOMPDFModule\View\Model\PdfModel;
use Interop\Container\ContainerInterface;
use Acl\Model As Acl;
use Accounts\Model As Accounts; 
use Purchase\Model As Purchase;
use Stock\Model As Stock;
use Tender\Model As Tender;
use Administration\Model As Administration;

class SupplyController extends AbstractActionController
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
		$this->_userloc = $this->_user->location;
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
		$supply = $this->getDefinedTable(Stock\SupplyTable::class)->getDateWise('supply_date',$year,$month);
		return new ViewModel(array(
			'supply' => $supply,
			'supply'           => $this->getDefinedTable(Stock\SupplyTable::class)->getAll(),
			'statusObj'        => $this->getDefinedTable(Acl\StatusTable::class),
			'minYear' 		   => $this->getDefinedTable(Purchase\PurchaseOrderTable::class)->getMin('po_date'),
			'data'             => $data,
			'partyObj'         => $this->getDefinedTable(Accounts\PartyTable::class),
		) );
	}
	
	
	/** 
	 * Add Purchase Order Action
	 */
	public function addsupplyAction()
	{
		$this->init();
		
		if($this->getRequest()->isPost()){
			$form = $this->getRequest()->getpost();						
			$location_prefix = $this->getDefinedTable(Administration\LocationTable::class)->getcolumn($form['destination'],'prefix');
			$getNo = $this->getDefinedTable(Stock\SupplyTable::class)->getLastNo();
			if($getNo > 0){
				$Number = $getNo+1;
			}
			else{
				$Number =1;
			}
			$data = array(
					'supply_no'		=> $Number, 
					'location'         	=> 1,
					'agency'         	=> $form['supplier'],
					'supply_date'          	=> $form['supply_date'],
					'tender'     		=> $form['tender'],
					'po'     			=> $form['po'],
					'pr'     			=> $form['pr'],
					'status' 			=> 2, 
					'author'           	=> $this->_author,
					'created'          	=> $this->_created,
					'modified'         	=> $this->_modified,
			);
			$data   = $this->_safedataObj->rteSafe($data);
			$result = $this->getDefinedTable(Stock\SupplyTable::class)->save($data);
			//print_r($data);exit;
			if($result > 0){ 
				$prd=$this->getDefinedTable(Purchase\PRDetailsTable::class)->get(array('purchase_receipt'=>$form['pr']));
				foreach($prd as $row):
					$supply_details = array(
		      					'supply' 				=> $result,
					     		'item'           		=> $row['item'],
								'item_class'     		=> $row['item_class'],
					     		'uom'            		=> $row['uom'],
					     		'quantity'  	 		=> $row['accept_qty'],
					     		'rate'      			=> $row['rate'],
					     		'total'      	 		=>  $row['rate']* $row['accept_qty'],
					     		'manufactured_date'  	=>  date('Y-m-d'),
					     		'expiry_date'      	 	=>  date('Y-m-d'),
						);
		     		$supply_details   = $this->_safedataObj->rteSafe($supply_details);
			     	$this->getDefinedTable(Stock\SupplyDetailTable::class)->save($supply_details);	
					//print_r($supply_details);exit;			     
					endforeach;
				$this->flashMessenger()->addMessage("success^ Successfully added new Supply :". $supply_no);
				return $this->redirect()->toRoute('supply', array('action' =>'viewsupply', 'id' => $result));
			}
			else{
				$this->flashMessenger()->addMessage("error^ Failed to add new Supply");
				return $this->redirect()->toRoute('addsupply');
			}		
		}		
		return new ViewModel( array(
				'user_location' => $this->_userloc,
				'suppliers'   	=> $this->getDefinedTable(Accounts\PartyTable::class)->get(array('p.role'=>'1')),
				'partyObj'   	=> $this->getDefinedTable(Accounts\PartyTable::class),
				'activities'  	=> $this->getDefinedTable(Administration\ActivityTable::class)->getAll(),
				'regions'     	=> $this->getDefinedTable(Administration\RegionTable::class)->getAll(),
				'locationObj'  	=> $this->getDefinedTable(Administration\LocationTable::class),
				'itemcls'    	=> $this->getDefinedTable(Stock\ItemClassTable::class)->getAll(),
				'tender'   		=> $this->getDefinedTable(Tender\TenderTable::class)->getTenderS(array('t.status'=>21)),
				'source_locs'	=> $this->getDefinedTable(Administration\UsersTable::class)->getColumn($this->_author,'location'),
				
				
		));		
	}
	/**
	 * Edit Purchase Order Action
	 * Ammend Purchase Order Action
	 */
	public function editsupplyAction()
	{
		$this->init();
		
		if($this->getRequest()->isPost()){
			$form = $this->getRequest()->getpost();
			$data = array(
					'id'               => $this->_id,
					'location'         => 1,
					'supplier'         => $form['supplier'],
					'po_date'          => $form['po_date'], 
					'po_amount'        => $form['po_amount'],
					'order_no'     		=> $form['order_no'],
					'note'              => $form['note'],
					'destination'		=> $form['destination'],
					'tender'     		=> $form['tender'],
					'status' 			=> 2, 
					'author'           => $this->_author,
					'created'          => $this->_created,
					'modified'         => $this->_modified,
			);
			$data   = $this->_safedataObj->rteSafe($data);
			$result = $this->getDefinedTable(Purchase\PurchaseOrderTable::class)->save($data);
				$id			  =	$form['id'];
				$item         = $form['item'];
				$uom          = $form['uom'];
				$quantity     = $form['quantity'];
				$rate         = $form['rate'];
				$remarks      = $form['remarks'];
				for($i=0; $i < sizeof($id); $i++):
					if(isset($item[$i]) && $item[$i] > 0):
					
						$po_details = array(
								'id'			=> $id[$i],
		      					'purchase_order' => $result,
					     		'item'           => $item[$i],
					     		'uom'            => $uom[$i],
					     		'quantity'  	 => $quantity[$i],
					     		'rate'      	 => $rate[$i],
								'remarks' 	 	 => $remarks[$i],
					      		'author'    	 => $this->_author,
					      		'created'   	 => $this->_created,
					      		'modified'  	 => $this->_modified
						);
		     		$po_details   = $this->_safedataObj->rteSafe($po_details);
			     	$this->getDefinedTable(Purchase\PODetailsTable::class)->save($po_details);		
				   	endif; 		     
				endfor;
				if(sizeof($id)!=sizeof($item)){
				for($i=sizeof($id); $i < sizeof($item); $i++):
					if(isset($item[$i]) && $item[$i] > 0):
					
						$po_details = array(
		      					'purchase_order' => $result,
					     		'item'           => $item[$i],
					     		'uom'            => $uom[$i],
					     		'quantity'  	 => $quantity[$i],
					     		'rate'      	 => $rate[$i],
								'remarks' 	 	 => $remarks[$i],
					      		'author'    	 => $this->_author,
					      		'created'   	 => $this->_created,
					      		'modified'  	 => $this->_modified
						);
		     		$po_details   = $this->_safedataObj->rteSafe($po_details);
			     	$this->getDefinedTable(Purchase\PODetailsTable::class)->save($po_details);		
				   	endif; 		     
				endfor;
				}
			
			$data   = $this->_safedataObj->rteSafe($data);
			$result1 = $this->getDefinedTable(Purchase\PurchaseOrderTable::class)->save($data);
			if($result > 0){
				$this->flashMessenger()->addMessage("success^ Successfully updated Purchase order no. ". $form['po_no']);
			}
			else{
				$this->flashMessenger()->addMessage("error^ Failed to update Purchase Order");
			}
			return $this->redirect()->toRoute('stock', array('action' =>'index', 'id' => $this->_id));
		}
		
		$supply = $this->getDefinedTable(Stock\SupplyTable::class)->get($this->_id);
		
		foreach ($supply as $sup):
		     if( $sup['status'] == "3" || $sup['status'] == "4"){
                     $this->flashMessenger()->addMessage("notice^ Cannot edit a canceled/closed Purchase Order");
				     return $this->redirect()->toRoute('purorder');		     	  
		     }
 
			 //$po_details = $this->getDefinedTable(Purchase\PODetailsTable::class)->get(array('purchase_order' => $sup['id'])); 
		endforeach;
		
		return new ViewModel( array(
				'supply' => $supply,
		        'supply_details' => $this->getDefinedTable(Stock\SupplyDetailTable::class)->get(array('supply' => $this->_id)),
				'agency'   => $this->getDefinedTable(Accounts\PartyTable::class)->get(array('p.role'=>'1')),
				'tender'     => $this->getDefinedTable(Tender\TenderTable::class)->getAll(),
				'locationObj' => $this->getDefinedTable(Administration\LocationTable::class),
				'partyObj'     => $this->getDefinedTable(Accounts\PartyTable::class),
				'activities'  => $this->getDefinedTable(Administration\ActivityTable::class)->getAll(),
				'statusObj'      => $this->getDefinedTable(Acl\StatusTable::class),
				'uom'      => $this->getDefinedTable(Stock\UomTable::class)->getAll(),
				'item' => $this->getDefinedTable(Stock\ItemTable::class)->getAll(),
				'itemObj'		=>$this->getDefinedTable(Stock\ItemTable::class),
				'itemClassObj'		=>$this->getDefinedTable(Stock\ItemClassTable::class),
				'uomObj'=> $this->getDefinedTable(Stock\UomTable::class),
				'itemcls'    	=> $this->getDefinedTable(Stock\ItemClassTable::class)->getAll(),
				'source_locs'	=> $this->getDefinedTable(Administration\UsersTable::class)->getColumn($this->_author,'location'),
		) );	
	}

    /**
	 * View Individual Purchase Order
	 *
	**/
	public function viewsupplyAction(){
		$this->init();	
		return new ViewModel( array(
				'supply'         => $this->getDefinedTable(Stock\SupplyTable::class)->get($this->_id),
		        'supplydObj'      => $this->getDefinedTable(Stock\SupplyDetailTable::class),
    		    'userTable'      => $this->getDefinedTable(Administration\UsersTable::class),
				'locationObj'    => $this->getDefinedTable(Administration\LocationTable::class),
				'statusObj'      => $this->getDefinedTable(Acl\StatusTable::class),
				'partyObj'      => $this->getDefinedTable(Accounts\PartyTable::class),
				'subheadObj'      => $this->getDefinedTable(Accounts\SubheadTable::class),
				'itemObj'      => $this->getDefinedTable(Stock\ItemTable::class),
				'uomObj'      => $this->getDefinedTable(Stock\UomTable::class),
				'classObj'      => $this->getDefinedTable(Stock\ItemClassTable::class),
				'company'      => $this->getDefinedTable(Administration\CompanyDetailTable::class)->get(array('id'=>1)),
				'bankObj'		=> $this->getDefinedTable(Administration\BankTable::class),
		) );
	}
	/**
	 * commit purchase order Action
	 * 
	 */
	public function commitsupplyAction(){
		$this->init();
		
		$pur_order = $this->getDefinedTable(Stock\SupplyTable::class)->get($this->_id);
		
		foreach ($pur_order as $porder):
		$data = array(
				'id'			=>$this->_id,
				'status' 		=> 4,
				'author'	    => $this->_author,
				'modified'      => $this->_modified,
		);
		$data   = $this->_safedataObj->rteSafe($data);
		$result = $this->getDefinedTable(Stock\SupplyTable::class)->save($data);
		if($result):
			$location=$this->getDefinedTable(Stock\SupplyTable::class)->getColumn($result,'location');
			foreach($this->getDefinedTable(Stock\SupplyDetailTable::class)->get(array('supply'=>$result)) as $spd):
				foreach($this->getDefinedTable(Stock\OpeningStockDtlsTable::class)->get(array('item'=>$spd['item'],'location'=>$location)) as $stockd);
				
				$data1 = array(
					'id'	=> $stockd['id'],
					'quantity'	=> $stockd['quantity']-$spd['quantity'],
					'author'	    => $this->_author,
					'modified'      => $this->_modified,
				);
				$result1 = $this->getDefinedTable(Stock\OpeningStockDtlsTable::class)->save($data1);
			endforeach;
			$this->flashMessenger()->addMessage("success^ Successfully commited Supply No".$porder['supply_no']);
			return $this->redirect()->toRoute('supply',array('action'=>'viewsupply','id'=>$this->_id));
		endif;
		endforeach;
	}
	/**
	 * Delete purchase order item action
	 */
	public function deleteAction()
	{
		$this->init(); 
		foreach($this->getDefinedTable(Purchase\PODetailsTable::Class)->get($this->_id) as $podetails);
		//foreach($this->getDefinedTable(Sales\SalesTable::Class)->get($salesd['sales']) as $sales);
		$result = $this->getDefinedTable(Purchase\PODetailsTable::Class)->remove($this->_id);
		if($result > 0):

				$this->flashMessenger()->addMessage("success^ Item deleted successfully");
			else:
				$this->_connection->rollback(); // rollback transaction over failure
				$this->flashMessenger()->addMessage("error^ Failed to delete item");
			endif;
			//end			
		
			return $this->redirect()->toRoute('purorder',array('action' => 'editporder','id'=>$podetails['purchase_order']));	
	}
	/**
	 * Add Supply detail Action
	 */
	public function addsupplydtlAction()
	{
		$this->init();
	
		$tender = $this->getDefinedTable(Stock\SupplyTable::class)->getColumn($this->_id,'tender');
		$po= $this->getDefinedTable(Purchase\PurchaseOrderTable::class)->getColumn(array('tender'=>$tender),'id');
		if($this->getRequest()->isPost()){
			$form = $this->getRequest()->getpost();
			$item_class=$form['item_class'];
			$item=$form['item'];
			$rate=$form['rate'];
			$amount =$form['amount'];
			$quantity =$form['quantity'];
			$mftg_date=$form['mftg_date'];
			$exp_date=$form['exp_date'];
			$remarks=$form['remarks'];
			for($i=0; $i < sizeof($item); $i++):
				if(isset($item[$i]) && is_numeric($item[$i])):
					$data = array(
						'supply'		 	=> $this->_id,
						'item' 				=> $item[$i],
						'item_class' 		=> $item_class[$i],
						'rate' 				=> $rate[$i],
						'expiry_date' 		=> $exp_date[$i],
						'manufactured_date' => $mftg_date[$i],
						'quantity' 			=> $quantity[$i],
						'total' 			=> $amount[$i],
						'uom'				=>1,
						'remarks' 			=> $remarks[$i],
						//'created' 			=>$this->_created,
						//'modified' 			=>$this->_modified,
					);
					$result = $this->getDefinedTable(Stock\SupplyDetailTable::class)->save($data);
				endif;
			endfor;
					if($result > 0){
						$data = array(
						'id' => $this->_id,
						'amount' => $form['total'],
						'author' =>$this->_author,
						//'created' =>$this->_created,
						'modified' =>$this->_modified,
					);
					$result1 = $this->getDefinedTable(Stock\SupplyTable::class)->save($data);
						 $this->flashMessenger()->addMessage("success^ Successfully added ");
					}
					else{
						$this->flashMessenger()->addMessage("Failed^ Failed to add");
					}
					 return $this->redirect()->toRoute('supply', array('action'=> 'viewsupply', 'id'=>$this->_id));
			}
		  
		return new ViewModel( array(
				'purchase'     => $this->getDefinedTable(Purchase\PODetailsTable::class)->get(array('purchase_order'=>$po)),
				'itemObj'		=>$this->getDefinedTable(Stock\ItemTable::class),
				'itemClassObj'		=>$this->getDefinedTable(Stock\ItemClassTable::class),
				'purchasedObj'		=>$this->getDefinedTable(Purchase\PODetailsTable::class),
				'supply'=> $this->_id,
				'tender'=> $tender,
				
				
		));
	}
	/**
	 * Get Item List According to Activity
	 */
	public function getitemactivityAction()
	{	$this->init();
		
		$form = $this->getRequest()->getPost();
		$activity_id = $form['activity_id'];
		$supplier_id = $form['supplier_id'];
		if($activity_id == '1'):
			$items = $this->getDefinedTable(Stock\ItemTable::class)->get(array('i.activity' => $activity_id,'i.supplier' => $supplier_id));
		else:
			$items = $this->getDefinedTable(Stock\ItemTable::class)->get(array('i.activity' => $activity_id));
		endif;
		$stock_item.="<option value=''></option>";
		foreach($items as $item):
		      $item_id =  $item['id'];
				if($item_id != 1150002 || $item_id == 2600122 || $item_id == 102001 || $item_id != 387002):
				    $stock_item .="<option value='".$item_id."'>".$item['code']."</option>";
				endif;
		endforeach;
		echo json_encode(array(
				'stock_item' => $stock_item,
		));
		exit;
	}
	
	/**
	 * Get Item UOM According to Item
	*/
	public function getitemuomAction()
	{
		$this->init();
		
		$form = $this->getRequest()->getPost();
		$item_id = $form['item_id'];
		
		$items = $this->getDefinedTable(Stock\ItemTable::class)->get($item_id);
		foreach($items as $item);
		$item_uoms = $this->getDefinedTable(Stock\UomTable::class)->get($item['uom']);
		
		$uoms .="<option value=''></option>";
		foreach($items as $item):
			$uoms .="<option value='".$item['st_uom_id']."'>".$item['st_uom_code']."</option>";
		endforeach;
		foreach($item_uoms as $item_uom):
			$uoms .="<option value='".$item_uom['uom_id']."'>".$item_uom['uom_code']."</option>";
		endforeach;
		
		echo json_encode(array(
				'uoms' => $uoms,
		));
		exit;
	}
	/**
	 * Get Item UOM According to Item
	*/
	public function getitemAction()
	{
		$this->init();
		
		$form = $this->getRequest()->getPost();
		$itemclass_id =$form['itemclassId'];
		
		$item = $this->getDefinedTable(Stock\ItemClassTable::class)->getitemByClass($itemclass_id);
		//print_r($item);exit;
		$itemlist ="<option value=''></option>";
		foreach($item as $items):
			$itemlist .="<option value='".$items['id']."'>".$items['name']."</option>";
		endforeach;
		
		echo json_encode(array(
				'item' => $itemlist,
		));
		exit;
	}
	
	
		/**
	 * Get Item UOM Purchase Receipt According to purchase order
	*/
	public function getprAction()
	{
		$this->init();
		
		$form = $this->getRequest()->getPost();
		$po_id =$form['poId'];
		$pr = $this->getDefinedTable(Purchase\PurchaseReceiptTable::class)->getPurchaseReceipt(array('pr.purchase_order'=>$po_id,'pr.status'=>4));
		
		//print_r($item);exit;
		$prlist ="<option value=''>Select</option>";
		foreach($pr as $row):
			$prlist .="<option value='".$row['id']."'>".$row['prn_no']."</option>";
		endforeach;
		
		echo json_encode(array(
				'prlist' => $prlist,
		));
		exit;
	}
	/**
	 * cancel purchase order Action
	 * 
	 */
	public function cancelporderAction(){
		$this->init();
		
		$pur_order = $this->getDefinedTable(Purchase\PurchaseOrderTable::class)->get($this->_id);
		
		foreach ($pur_order as $porder):
			$data = array(
					'id'			=>$this->_id,
					'status' 		=> 4,
					'author'	    => $this->_author,
					'modified'      => $this->_modified,
			);
			$data   = $this->_safedataObj->rteSafe($data);
			$result = $this->getDefinedTable(Purchase\PurchaseOrderTable::class)->save($data);
			if($result):
			$this->flashMessenger()->addMessage("success^ Successfully cancelled PO No.".$porder['po_no']);
			return $this->redirect()->toRoute('purorder',array('action'=>'viewporder','id'=>$this->_id));
			endif;
		endforeach;
	}
	public function getuomAction()
	{
		$form = $this->getRequest()->getPost();
		$itemId =$form['itemId'];
		$item = $this->getDefinedTable(Stock\ItemTable::class)->get(array('i.id'=>$itemId));
		$selectedUomId = $item[0]['uom'];
		$uom = $this->getDefinedTable(Stock\UomTable::class)->get(array('id' => $selectedUomId));
		$uomop = "<option value=''></option>";
		foreach($item as $items);
		$uom = $this->getDefinedTable(Stock\UomTable::class)->get(array('id'=>$items['uom']));
		foreach($uom as $uoms):
			$selected = ($uoms['id'] == $selectedUomId) ? "selected" : "";
        $uomop .= "<option value='" . $uoms['id'] . "' $selected>" . $uoms['code'] . "</option>";
		endforeach;
		echo json_encode(array(
				'uom' => $uomop,
		));
		exit;
	}
	public function getsupplierAction()
	{
		$form = $this->getRequest()->getPost();
		$tender = $form['tender'];

		$supply = $this->getDefinedTable(Tender\TenderTable::class)->get($tender);
		$selectedsup = $supply[0]['agency'];
		
		$sup = $this->getDefinedTable(Accounts\PartyTable::class)->get($selectedsup);
		$supplier = "<option value=''></option>";
		$po = $this->getDefinedTable(Purchase\PurchaseOrderTable::class)->get(array('tender'=>$tender));
		
		//print_r($item);exit;
		$polist ="<option value=''>Select</option>";
		foreach($po as $row):
			$polist .="<option value='".$row['id']."'>".$row['po_no']."</option>";
		endforeach;
		foreach ($sup as $sup) {
			$isSelected = ($sup['id'] == $selectedsup) ? ' selected' : '';
			$supplier .= "<option value='" . $sup['id'] . "'" . $isSelected . ">" . $sup['name'] . "</option>";
		}
			echo json_encode(array(
					'supplier' => $supplier,
					'polist'	=> $polist,
			));
			exit;
	}
	
}
