<?php
session_start();

function failRequest($message) {
  http_response_code(400);
  exit($message);
}

//get customer name from session
if(isset($_SESSION['name'])){
   $cname=trim($_SESSION['name']);
}else {
  failRequest('Session not available. Please restart from the search page.');
}


//get datas from previous page
$pname=trim($_GET["pname"] ?? '');
$price=$_GET["price"] ?? '';
$status=trim($_GET["status"] ?? '');

if ($pname === '' || $status === '' || !is_numeric($price)) {
  failRequest('Invalid order request.');
}

$price = (float)$price;


//corner case 1:product not available!
if($status!='available'){
	echo "Sorry,the product is no longer available now!<br>";
	echo"<a href='javascript:history.back(1);'>Back to previous page</a>";
	exit();
}

//set up database connection
$mysql_server_name="127.0.0.1";
$mysql_username="root";
$mysql_password="123456";
$mysql_database="p1";
$connection=mysqli_connect($mysql_server_name,$mysql_username,$mysql_password,$mysql_database) or die('Could not connect: ' . mysqli_connect_error());

//corner case 2:check whether the customer exists
$queryCustomer='select * from customer where cname=?';
$customerStmt=mysqli_prepare($connection,$queryCustomer) or die("Couldn't prepare queryCustomer: ". mysqli_error($connection));
mysqli_stmt_bind_param($customerStmt,'s',$cname);
mysqli_stmt_execute($customerStmt) or die("Couldn't execute queryCustomer: ". mysqli_error($connection));
$customerResult=mysqli_stmt_get_result($customerStmt);
if($customerResult->num_rows==0){
	exit("Please register before order!");
}

//check whether there is pending order of the product for the customer
$queryPending='select * from purchase where cname=? and pname=? and status=\'pending\'';
$pendingStmt=mysqli_prepare($connection,$queryPending) or die ("Couldn't prepare queryPending: " . mysqli_error($connection));
mysqli_stmt_bind_param($pendingStmt,'ss',$cname,$pname);
mysqli_stmt_execute($pendingStmt) or die ("Couldn't execute queryPending: " . mysqli_error($connection));
$pendingResult=mysqli_stmt_get_result($pendingStmt);

//no such pending order->insert a new order
if($pendingResult->num_rows==0){
	$queryInsert="insert into purchase values(?, ?, now(), '1', ?, 'pending')";
	$insertStmt=mysqli_prepare($connection,$queryInsert) or die ("Couldn't prepare queryInsert: " . mysqli_error($connection));
	mysqli_stmt_bind_param($insertStmt,'ssd',$cname,$pname,$price);
	mysqli_stmt_execute($insertStmt) or die ("Couldn't execute queryInsert: " . mysqli_error($connection));
	echo "<h1>Order Successfully!Thanks for your purchase!</h1>";
}else{//has such pending order->update the old order
	$queryUpdate="update purchase set putime=now(),quantity=quantity+1,puprice=puprice+? where cname=? and pname=? and status='pending'";
	$updateStmt=mysqli_prepare($connection,$queryUpdate) or die ("Couldn't prepare queryUpdate: " . mysqli_error($connection));
	mysqli_stmt_bind_param($updateStmt,'dss',$price,$cname,$pname);
	mysqli_stmt_execute($updateStmt) or die ("Couldn't execute queryUpdate: " . mysqli_error($connection));
	echo "<h1>Reorder successfully!Thanks for your order!</h1>";
}

mysqli_stmt_close($customerStmt);
mysqli_stmt_close($pendingStmt);
if (isset($insertStmt)) {
  mysqli_stmt_close($insertStmt);
}
if (isset($updateStmt)) {
  mysqli_stmt_close($updateStmt);
}
mysqli_close($connection);
?>
