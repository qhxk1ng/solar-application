
<html>
<head>
<title>Welcome</title>
<style type="text/css">
<!--
.style1 {color: #990000}
-->
</style>
</head>

<body>

<meta name="viewport" content="width=device-width, initial-scale=1.0">
 <h2 class="style1"> <img src="emblem.jpg" align="left" alt="imageerror"> Index Solar Syatems<br />
        Kothamangalam</h2><h4><span class="style1"> Solar Production Monitoring System</span></h4><hr>

</h4>
<p>

<?php
 include("database.php");

  // if($_SERVER["REQUEST_METHOD"] == "POST") 
   //{
      // username and password sent from form 
      
  $htmlContent ="Data=0<br>Customer=Basil<br>Serial=123456<br>Today=10.0<br>Month=90.6<br>Year=393.9<br>Total=456.9<br>Fault=0<br>Va=247<br>Ia=12.74<br>Ip=12.29<br>Vp=270<br>f=50.3<br>T=56<br>P=3224<br>Time=12:56:22<br>Date=06/05/25<br>Packet=19<br>end";

$lines = explode("<br>", $htmlContent);
$result=[];
$parts=[];
$row=0;
	foreach ($lines as $line) 
	{
		// Skip empty lines or 'end'
		if (trim($line) === '' || trim($line) === 'end')
		 {
			continue;
		 }
		// Split key=value
		$parts = explode("=", $line);
		$key = trim($parts[1]);
		$result[$row] = $key;
		$row=$row+1;	
		
	}
		
	$result=mysqli_query($db,"INSERT INTO invdata VALUES('$result[0]','$result[1]','$result[2]','$result[3]','$result[4]','$result[5]','$result[6]','$result[7]','$result[8]','$result[9]','$result[10]','$result[11]','$result[12]','$result[13]','$result[14]','$result[15]','$result[16]','$result[17]')");
if ($result==0)
	{
	echo ("Error description : " . mysqli_error($db));
	}
	else
	echo "data saved";
	 //echo "<script> alert('Data Saved....')</script>";
   
?>


</body>
</html>

