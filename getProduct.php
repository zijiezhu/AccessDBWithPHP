<?php
session_start();

function failRequest($message) {
  http_response_code(400);
  exit($message);
}

$customerName = trim($_GET['cname'] ?? '');
$keyword = trim($_GET['keyword'] ?? '');

if ($customerName === '' || $keyword === '') {
  failRequest('Customer name and keyword are required.');
}

$_SESSION['name'] = $customerName;
?>
<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.01 Transitional//EN"
                      "http://www.w3.org/TR/html401/loose.dtd">
<html>
<head>
  <meta http-equiv="Content-Type" 
      content="text/html; charset=iso-8859-1">
  <title>product</title>
</head>
<body >
<?php
//set up database connection
$mysql_server_name="127.0.0.1";
$mysql_username="root";
$mysql_password="123456";
$mysql_database="p1";
$connection=mysqli_connect($mysql_server_name,$mysql_username,$mysql_password,$mysql_database) or die('Could not connect: ' . mysqli_connect_error());

//query products matching keyword
$queryProduct = 'select * from product where pdescription like ?';
$stmt = mysqli_prepare($connection, $queryProduct) or die("Couldn't prepare query: " . mysqli_error($connection));
$searchTerm = "%{$keyword}%";
mysqli_stmt_bind_param($stmt, 's', $searchTerm);
mysqli_stmt_execute($stmt) or die("Couldn't execute query: " . mysqli_error($connection));
$result = mysqli_stmt_get_result($stmt);

//corner case:no related product exists
if($result->num_rows==0){
	echo "No related products!<br>";
	echo"<a href='javascript:history.back(1);'>Back to main page</a>";
	exit();
}
//print table heading
echo "<table border = \"1\">\n";
echo "<tr>";
echo "<th>Product</th>";
echo "<th>Description</th>";
echo "<th>Price</th>";
echo "<th>Status</th>";
echo "<th></th>";
echo "</tr>";

//print query result in table
while($row=mysqli_fetch_array($result,MYSQLI_ASSOC)){
	    echo "\t<tr>\n";
		
	    foreach($row as $display){
	    	echo "\t\t<td>" . htmlspecialchars((string)$display, ENT_QUOTES, 'UTF-8') . "</td>\n";
		}
		//print order button for every product(pass data for next page to process the order) 
		$query = http_build_query(array(
			'pname' => $row['pname'],
			'price' => $row['pprice'],
			'status' => $row['pstatus']
		));
		echo "<td><input name=\"minus\" type=\"button\" value=\"order\" onclick=\"location.href='orderProduct.php?{$query}'\"/></td>";
	    echo "\t</tr>\n";
}
echo "</table>\n";

mysqli_stmt_close($stmt);
mysqli_close($connection);
?>
</body>
</html>
