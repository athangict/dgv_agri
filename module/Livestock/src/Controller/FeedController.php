<?php
namespace Livestock\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\View\Model\ViewModel;
use Laminas\Db\TableGateway\TableGateway;
use Laminas\Authentication\AuthenticationService;
use Interop\Container\ContainerInterface;
use Accounts\Model As Accounts;
use Acl\Model As Acl;
use Administration\Model As Administration;
use Livestock\Model As Livestock;
use Laminas\EventManager\EventManagerInterface;
class FeedController extends AbstractActionController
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
	protected $_connection; //Transaction connection
    
	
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
		$this->_safedataObj = $this->safedata();
		$this->_connection = $this->_container->get('Laminas\Db\Adapter\Adapter')->getDriver()->getConnection();


	}
	
	/**
	 * index Action
	 */
	public function feedAction()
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
			'feed' => $this->getDefinedTable(Livestock\FeedTable::class)->getDateWise($data), // Filtered data
			'locationObj' => $this->getDefinedTable(Administration\LocationTable::class),
			'feedObj'  	=> $this->getDefinedTable(Livestock\FeedBrandTable::class),
			'location' => $this->getDefinedTable(Administration\LocationTable::class)->getAll(),
			'data' => $data, // Pass selected location to view
		));
}
	
	/**
	 * addpayment Action
	 */
	public function addfeedAction()
	{
		$this->init();
		
		if($this->getRequest()->isPost()){
			$form = $this->getRequest()->getpost();						
			$data = array(
					'location'         => $form['location'],
					'date'          => $form['date'], 
					'remarks'              => $form['remarks'],
					'feed_brand'          => $form['feed_brand'],
					'unit'          => $form['unit'],
					'quantity'        => $form['quantity'],
					'cost'              => $form['cost'],
					'total_cost' 			=>  $form['total_cost'],
					'quantity_issued'           => $form['quantity_issued'],
					'balance'          => $form['balance'],
					'status'      =>2,
			);
			$data   = $this->_safedataObj->rteSafe($data);
			$result = $this->getDefinedTable(Livestock\FeedTable::class)->save($data);
			if($result > 0){ 
				$this->flashMessenger()->addMessage("success^ Successfully added new Feed :");
				return $this->redirect()->toRoute('feed', array('action' =>'viewfeed', 'id' => $result));
			}
			else{
				$this->flashMessenger()->addMessage("error^ Failed to add new Feed");
				return $this->redirect()->toRoute('feed', array('action' =>'addfeed'));
			}		
		}		
		return new ViewModel( array(
				'feedbrand'  	=> $this->getDefinedTable(Livestock\FeedBrandTable::class)->getAll(),
				'location' 	=> $this->getDefinedTable(Administration\LocationTable::class)->getAll(),
				
		));		 
	}
	/**
	 * Edit Bill Action                                                                                                                                                      
	 */
	public function editfeedAction()
	{
		$this->init();
		
		if($this->getRequest()->isPost()){
			$form = $this->getRequest()->getpost();						
			$data = array(
                    'id'               => $this->_id,
					'date'          => $form['date'],
					'feed_brand'          => $form['feed_brand'],
					'unit'          => $form['unit'],
					'quantity'        => $form['quantity'],
					'cost'              => $form['cost'],
					'total_cost' 			=>  $form['total_cost'],
					'quantity_issued'           => $form['quantity_issued'],
					'balance'          => $form['balance'],
			);
			$data   = $this->_safedataObj->rteSafe($data);
			
			$result = $this->getDefinedTable(Livestock\FeedTable::class)->save($data);
			if($result > 0){ 
				$this->flashMessenger()->addMessage("success^ Successfully added edit Feed");
				return $this->redirect()->toRoute('feed', array('action' =>'viewfeed'));
			}
			else{
				$this->flashMessenger()->addMessage("error^ Failed to add edit feed");
				return $this->redirect()->toRoute('feed');
			}		
		}			
		$ViewModel = new ViewModel([
			'title' => 'Edit Feed',
			'breed' 	=> $this->getDefinedTable(Livestock\FeedTable::class)->get($this->_id),
	]);
	$ViewModel->setTerminal(False);
	return $ViewModel;
	}
	public function viewbreedAction()
	{
		$this->init();
		$feed = $this->getDefinedTable(Livestock\FeedTable::class)->get($this->_id);
		return new ViewModel(array(
			'feed' => $feed,
			
			
		) );
	}
	/**
	 * view individual supplier payment
	 */
	public function viewfeedAction()
	{
		$this->init();
		$feed = $this->getDefinedTable(Livestock\FeedTable::class)->get($this->_id);
		return new ViewModel(array(
			'feed' => $feed,
			
			
		) );
	}
	public function commitfeedAction(){
		$this->init();
		
		$data = array(
				'id'			=>$this->_id,
				'status' 		=> 4,
				
		);
		$data   = $this->_safedataObj->rteSafe($data);
		$result = $this->getDefinedTable(Livestock\FeedTable::class)->save($data);
		if($result):
			$this->flashMessenger()->addMessage("success^ Successfully commited ");
		else:
			$this->flashMessenger()->addMessage("error^ Failed to Commit");
		endif;
		return $this->redirect()->toRoute('feed',array('action'=>'viewfeed','id'=>$this->_id));
		
	}
	public function commitmilkingdtlsAction(){
		$this->init();
		
		$data = array(
				'id'			=>$this->_id,
				'status' 		=> 4,
		);
		$data   = $this->_safedataObj->rteSafe($data);
		$result = $this->getDefinedTable(Livestock\MilkingDtlsTable::class)->save($data);
		if($result):
			$this->flashMessenger()->addMessage("success^ Successfully commited ");
		else:
			$this->flashMessenger()->addMessage("error^ Failed to Commit");
		endif;
		return $this->redirect()->toRoute('breed',array('action'=>'calving','id'=>$this->_id));
		
	}
	/**
	 * Process Bill Action
	 *
	 */
	public function processbillAction()
	{
		$this->init();	
		if($this->getRequest()->isPost()):		
			$form = $this->getRequest()->getPost()->toArray();		
			$this->_connection->beginTransaction(); //***Transaction begins here***//
			/*Get users under destination location with sub role Depoy Manager*/
			$sourceLocation = $this->getDefinedTable(Purchase\PaymentTable::class)->getColumn($form['bill_id'], 'location');
			foreach($this->getDefinedTable(Purchase\PaymentTable::class)->get($form['bill_id']) as $bill);

			$loc = $this->getDefinedTable(Administration\LocationTable::class)->getcolumn($bill['location'], 'prefix');
			$prefix = $this->getDefinedTable(Accounts\JournalTable::class)->getcolumn(11,'prefix');
			$date = date('ym',strtotime(date('Y-m-d')));
			$tmp_VCNo = $loc.'-'.$prefix.$date;
			
			$results = $this->getDefinedTable(Accounts\TransactionTable::class)->getSerial($tmp_VCNo);
			
			$pltp_no_list = array();
			foreach($results as $result):
				array_push($pltp_no_list, substr($result['voucher_no'], 13));
			endforeach;
			$next_serial = max($pltp_no_list) + 1;
				
			switch(strlen($next_serial)){
				case 1: $next_dc_serial = "0000".$next_serial; break;
				case 2: $next_dc_serial = "000".$next_serial;  break;
				case 3: $next_dc_serial = "00".$next_serial;   break;
				case 4: $next_dc_serial = "0".$next_serial;    break;
				default: $next_dc_serial = $next_serial;       break;
				}	
		$voucher_no = $tmp_VCNo.$next_dc_serial;
		$region=$this->getDefinedTable(Administration\LocationTable::class)->getColumn($bill['location'],'region');
			if($form['action'] == "1")  
			    {    /* Send bill */
					$data = array(
						'id'			=> $form['bill_id'],
						'remarks'		=> $form['remarks'],
						'status' 		=> 6,
						'author'	    => $this->_author,
						'modified'      => $this->_modified,
				    );
					if($bill['transaction']>0){
						$data1 = array(
							'id'				=> $bill['transaction'],
							'voucher_date' 		=> $bill['billing_date'],
							'voucher_type' 		=> 11,
							'region'   			=>$region,
							'doc_id'   			=>"billing",
							'against'			=>0,
							'voucher_no' 		=> $voucher_no,
							'voucher_amount' 	=> str_replace( ",", "",$bill['net_amount']),
							'status' 			=> 6, // status initiated 
							'remark'			=> $bill['note'],
							'author' 			=>$this->_author,
							'created' 			=>$this->_created,  
							'modified' 			=>$this->_modified,
						);
						$resultt = $this->getDefinedTable(Accounts\TransactionTable::class)->save($data1);
					}
					else{
						$data1 = array(
							'voucher_date' 		=> $bill['billing_date'],
							'voucher_type' 		=> 11,
							'region'   			=>$region,
							'doc_id'   			=>"billing",
							'voucher_no' 		=> $voucher_no,
							'against'			=>0,
							'voucher_amount' 	=> str_replace( ",", "",$bill['net_amount']),
							'status' 			=> 6, // status initiated 
							'remark'			=> $bill['note'],
							'author' 			=>$this->_author,
							'created' 			=>$this->_created,  
							'modified' 			=>$this->_modified,
						);
						$resultt = $this->getDefinedTable(Accounts\TransactionTable::class)->save($data1);
					}
					
					if($resultt >0){
						$flow=array(
							'flow' 				=> 2,
							'application' 		=> $resultt,
							'activity'			=>$bill['location'],
							'actor'   			=>3,
							'action' 			=> "2|4",
							'routing' 			=> 2,
							'status' 			=> 6, // status initiated 
							'routing_status'	=>2,
							'action_performed'	=>1,
							'description'		=>"expense",
							'author' 			=>$this->_author,
							'created' 			=>$this->_created,  
							'modified' 			=>$this->_modified,
						);
						$flow=$this->getDefinedTable(Administration\FlowTransactionTable::class)->save($flow);
						$pr=$this->getDefinedTable(Purchase\PaymentTable::class)->getColumn($form['bill_id'],'prn_no');
						$po=$this->getDefinedTable(Purchase\PurchaseReceiptTable::class)->getColumn($pr,'purchase_order');
						foreach($this->getDefinedTable(Purchase\PODetailsTable::class)->get(array('purchase_order'=>$po)) as $pod);
						$tdetailsdata = array(
							'transaction' => $resultt,
							'voucher_dates' => $bill['billing_date'],
							'voucher_types' => 11,
							'location' => $bill['location'],
							'head' => $this->getDefinedTable(Accounts\SubheadTable::class)->getColumn($pod['subhead'],'head'),
							'sub_head' =>$pod['subhead'],
							'bank_ref_type' => '',
							'debit' =>$bill['total'],
							'credit' =>'0.00',
							'against' =>'0',
							'reconcile'=>'0',
							'ref_no'=> '', 
							'type' => '1',//user inputted  data  
							'status' => 6, // status appied
							'activity'=>$bill['location'],
							'author' =>$this->_author,
							'created' =>$this->_created,
							'modified' =>$this->_modified,
						);
						$tdetailsdata = $this->_safedataObj->rteSafe($tdetailsdata);
						$result1 = $this->getDefinedTable(Accounts\TransactiondetailTable::class)->save($tdetailsdata);
						$subhead = $this->getDefinedTable(Accounts\SubheadTable::class)->getColumn(array('ref_id'=>$bill['supplier'],'type'=>2),'id');
						$head = $this->getDefinedTable(Accounts\SubheadTable::class)->getColumn(array('ref_id'=>$bill['supplier'],'type'=>2),'head');
						$tdetailsdata = array(
							'transaction' => $resultt,
							'voucher_dates' => $bill['billing_date'],
							'voucher_types' => 11,
							'location' => $bill['location'],
							'head' =>$head,
							'sub_head' =>$subhead,
							'bank_ref_type' => '',
							'debit' =>'0.00',
							'against' =>'0',
							'credit' =>$bill['net_amount'],
							'ref_no'=> $bill['ref_no'],
							'reconcile'=>'0', 
							'type' => '1',//user inputted  data
							'status' => 6, // status applied
							'activity'=>$bill['location'],
							'author' =>$this->_author,
							'created' =>$this->_created,
							'modified' =>$this->_modified,
						);
						$tdetailsdata = $this->_safedataObj->rteSafe($tdetailsdata);
						$result1 = $this->getDefinedTable(Accounts\TransactiondetailTable::class)->save($tdetailsdata);
					}
					//Transaction for freight charges
					if($bill['freight_party']!=-1){
					$tdetailsdata = array(
						'transaction' => $resultt,
						'voucher_dates' => $bill['billing_date'],
						'voucher_types' => 11,
						'location' => $bill['location'],
						'head' =>$this->getDefinedTable(Accounts\SubheadTable::class)->getColumn($bill['freight_party'],'head'),
						'sub_head' => $bill['freight_party'],
						'bank_ref_type' => '',
						'debit' =>'0.00',
						'against' =>'0',
						'reconcile'=>'0',
						'credit' =>$bill['freight'],
						'ref_no'=> $bill['freight_ref'], 
						'type' => '1',//user inputted  data
						'status' => 6, // status applied
						'activity'=>$bill['location'],
						'author' =>$this->_author,
						'created' =>$this->_created,
						'modified' =>$this->_modified,
					);
					$tdetailsdata = $this->_safedataObj->rteSafe($tdetailsdata);
					$result1 = $this->getDefinedTable(Accounts\TransactiondetailTable::class)->save($tdetailsdata);
					}
					if($bill['tax_party']!=-1){
						$tdetailsdata = array(
							'transaction' => $resultt,
							'voucher_dates' => $bill['billing_date'],
							'voucher_types' => 11,
							'location' => $bill['location'],
							'head' =>$this->getDefinedTable(Accounts\SubheadTable::class)->getColumn($bill['tax_party'],'head'),
							'sub_head' => $bill['tax_party'],
							'bank_ref_type' => '',
							'debit' =>'0.00',
							'against' =>'0',
							'reconcile'=>'0',
							'credit' =>$bill['tax'],
							'ref_no'=> $bill['tax_ref'], 
							'type' => '1',//user inputted  data
							'status' => 6, // status applied
							'activity'=>$bill['location'],
							'author' =>$this->_author,
							'created' =>$this->_created,
							'modified' =>$this->_modified,
						);
						$tdetailsdata = $this->_safedataObj->rteSafe($tdetailsdata);
						$result1 = $this->getDefinedTable(Accounts\TransactiondetailTable::class)->save($tdetailsdata);
					}
					$data1 = array(
						'id'			=> $form['bill_id'],
						'transaction'	=> $resultt,
					);
					$results = $this->getDefinedTable(Purchase\PaymentTable::class)->save($data1);	

				}
					$message = "Successfully Send Bill";
					$br = "New Bill send"; 
			//print_r($data);exit;	
			$result = $this->getDefinedTable(Purchase\PaymentTable::class)->save($data);	
			$bill_no = $this->getDefinedTable(Purchase\PaymentTable::class)->getColumn($form['bill_id'], 'bill_no');		
		
			if($result):
			    	$notification_data = array(
					    'route'         => 'transaction',
						'action'        => 'viewcredit',
						'key' 		    => $resultt,
						'description'   => $br,
						'author'	    => $this->_author,
						'created'       => $this->_created,
						'modified'      => $this->_modified,   
					);
					//print_r($notification_data);exit;
					$notificationResult = $this->getDefinedTable(Acl\NotificationTable::class)->save($notification_data);
					//echo $notificationResult; exit;
					if($notificationResult > 0 ){	
						if($form['action'] == "1"){
							$user = $this->getDefinedTable(Administration\UsersTable::class)->get(array('region'=>$region,'role'=>array('3')));
						}
						else if($form['action'] == "2"){
							$user = $this->getDefinedTable(Administration\UsersTable::class)->get(array('role'=>array('5')));
						}
						else if($form['action'] == "3"||$form['action'] == "4"){
							$user = $this->getDefinedTable(Administration\UsersTable::class)->get(array('role'=>array('2')));
						}
						foreach($user as $row):						    
						    $user_location_id = $this->getDefinedTable(Administration\UsersTable::class)->getColumn($row['id'], 'location');
						    if($user_location_id == $sourceLocation ):						
							    $notify_data = array(
								    'notification' => $notificationResult,
									'user'    	   => $row['id'],
									'flag'    	 => '0',
									'desc'    	 => $br,
									'author'	 => $this->_author,
									'created'    => $this->_created,
									'modified'   => $this->_modified,  
 								);
								//print_r($notify_data);exit;
								$notifyResult = $this->getDefinedTable(Acl\NotifyTable::class)->save($notify_data);
							endif;
						endforeach;
					}
				$this->_connection->commit(); // commit transaction over success
				$this->flashMessenger()->addMessage("success^".$message);
			else:
			    $this->flashMessenger()->addMessage("error^ Cannot send good request");			  
			endif;
			return $this->redirect()->toRoute('billing',array('action'=>'viewbilling','id'=>$form['bill_id']));
		endif; 		
		$viewModel =  new ViewModel(array(
			'title' => 'Billing',
			'id'  => $this->_id,
			'userID' => $this->_author,
		));	
		$viewModel->setTerminal('false');
        return $viewModel;	
	}
	
	
	/**
	 * Action for getting Purchase Receipt No
	 */
	public function getprnAction()
	{
		$form = $this->getRequest()->getPost();
		$location =$form['location'];
			$receipt = $this->getDefinedTable(Purchase\PurchaseReceiptTable::class)->get(array('location'=>$location));
			$receiptopt ="<option value=''></option>";
			foreach($receipt as $receipt):
				$receiptopt .="<option value='".$receipt['id']."'>".$receipt['prn_no']."</option>";
			endforeach;
		echo json_encode(array(
				'prn' => $receiptopt,
		));
		exit;
	}
	/**
	 * Action for getting Purchase Receipt No
	 */
	public function getsupplierAction()
	{
		$form = $this->getRequest()->getPost();
		$prn_no = $form['prn_no'];

		$pr = $this->getDefinedTable(Purchase\PurchaseReceiptTable::class)->get($prn_no);
		$selectedsup = $pr[0]['supplier'];
		$sum=$this->getDefinedTable(Purchase\PRDetailsTable::class)->getSum('rate','accept_qty',array('purchase_receipt'=>$prn_no));
		$sup = $this->getDefinedTable(Accounts\PartyTable::class)->get($selectedsup);
		$supplier = "<option value=''></option>";
		foreach ($sup as $sup) {
			$isSelected = ($sup['id'] == $selectedsup) ? ' selected' : '';
			$supplier .= "<option value='" . $sup['id'] . "'" . $isSelected . ">" . $sup['name'] . "</option>";
		}
			echo json_encode(array(
					'supplier' => $supplier,
					'sum'=>$sum,
			));
			exit;
	}
	/**
	 * Action to delete  Bill
	 */
	public function deletebillAction()
	{
		$this->init();	
		$bill_no = $this->_id;
		
		$tranid = $this->getDefinedTable(Accounts\TransactionTable::class)->getColumn(array('remark'=>$bill_no,'doc_id'=>"billing"),'id');
		foreach($this->getDefinedTable(Accounts\TransactiondetailTable::class)->get(array('transaction'=>$tranid)) as $td):
			$reult1=$this->getDefinedTable(Accounts\TransactiondetailTable::class)->remove($td['id']);
		endforeach;
		$result2= $this->getDefinedTable(Accounts\TransactionTable::class)->remove($tranid);
		$result3=$this->getDefinedTable(Purchase\PaymentTable::class)->remove($bill_no);
		if($result3 > 0):

			$this->flashMessenger()->addMessage("success^ Bill deleted successfully");
		else:
			$this->_connection->rollback(); // rollback transaction over failure
			$this->flashMessenger()->addMessage("error^ Failed to delete Bill");
		endif;
		//end			
	
		return $this->redirect()->toRoute('billing',array('action' => 'index'));	
	}
}