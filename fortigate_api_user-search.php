<?php

// Search FortiGate users by IP address or username and render a HTML table.
function ipsearch($search) {
global $fghost, $fgapikey, $fgvdom, $fghost2, $fgapikey2, $fgvdom2;

$search = trim((string) $search);
$search = str_replace(array(' ', '-'), '', $search);
$isIp = filter_var($search, FILTER_VALIDATE_IP) !== false;
$searchRegex = null;

if ($search !== '' && !$isIp) {
	// Escape user input before putting it into a regex.
	$searchRegex = '/' . preg_quote($search, '/') . '/i';
}
 

// Query authenticated users from FortiGate #2.
$url1 = 'https://'.$fghost2.'/api/v2/monitor/user/firewall/?vdom='.$fgvdom2.'&format=username|ipaddr|method|server';
$curl_connection = curl_init($url1);

curl_setopt($curl_connection, CURLOPT_VERBOSE, false);
curl_setopt($curl_connection, CURLOPT_SSL_VERIFYPEER, TRUE);
curl_setopt($curl_connection, CURLOPT_RETURNTRANSFER, true);
curl_setopt($curl_connection, CURLOPT_SSL_VERIFYHOST, 2);
curl_setopt($curl_connection, CURLOPT_CONNECTTIMEOUT, 5);
curl_setopt($curl_connection, CURLOPT_HTTPHEADER, array(
	'Authorization: Bearer ' . $fgapikey2
));


$response = curl_exec($curl_connection);
$curl_err1 = curl_error($curl_connection);
$curl_info1 = curl_getinfo($curl_connection);
$tmp_data1 = json_decode($response);
$data = (is_object($tmp_data1) && isset($tmp_data1->results) && is_array($tmp_data1->results))
	? $tmp_data1->results
	: array();


// Query unauthenticated devices from FortiGate #1.
$url2 = 'https://'.$fghost.'/api/v2/monitor/user/device/query/?vdom='.$fgvdom.'&format=unauth_user|ipv4_address|hostname';
$curl_connection2 = curl_init($url2);

curl_setopt($curl_connection2, CURLOPT_VERBOSE, false);
curl_setopt($curl_connection2, CURLOPT_SSL_VERIFYPEER, TRUE);
curl_setopt($curl_connection2, CURLOPT_RETURNTRANSFER, true);
curl_setopt($curl_connection2, CURLOPT_SSL_VERIFYHOST, 2);
curl_setopt($curl_connection2, CURLOPT_CONNECTTIMEOUT, 5);
curl_setopt($curl_connection2, CURLOPT_HTTPHEADER, array(
	'Authorization: Bearer ' . $fgapikey
));


$response2 = curl_exec($curl_connection2);
$curl_err2 = curl_error($curl_connection2);
$curl_info2 = curl_getinfo($curl_connection2);
$tmp_data2 = json_decode($response2);
$data2 = (is_object($tmp_data2) && isset($tmp_data2->results) && is_array($tmp_data2->results))
	? $tmp_data2->results
	: array();


// Query unauthenticated devices from FortiGate #2.
$url3 = 'https://'.$fghost2.'/api/v2/monitor/user/device/query/?vdom='.$fgvdom2.'&format=unauth_user|ipv4_address|hostname';
$curl_connection3 = curl_init($url3);

curl_setopt($curl_connection3, CURLOPT_VERBOSE, false);
curl_setopt($curl_connection3, CURLOPT_SSL_VERIFYPEER, TRUE);
curl_setopt($curl_connection3, CURLOPT_RETURNTRANSFER, true);
curl_setopt($curl_connection3, CURLOPT_SSL_VERIFYHOST, 2);
curl_setopt($curl_connection3, CURLOPT_CONNECTTIMEOUT, 5);
curl_setopt($curl_connection3, CURLOPT_HTTPHEADER, array(
	'Authorization: Bearer ' . $fgapikey2
));


$response3 = curl_exec($curl_connection3);
$curl_err3 = curl_error($curl_connection3);
$curl_info3 = curl_getinfo($curl_connection3);
$tmp_data3 = json_decode($response3);
$data3 = (is_object($tmp_data3) && isset($tmp_data3->results) && is_array($tmp_data3->results))
	? $tmp_data3->results
	: array();


$apiErrors = array();

curl_close($curl_connection);
curl_close($curl_connection2);
curl_close($curl_connection3);

// Basic error logging for failed requests.
if ($response === false || ($curl_info1['http_code'] ?? 0) >= 400) {
	$msg = 'FortiGate API error (firewall): ' . ($curl_err1 ?: 'HTTP ' . ($curl_info1['http_code'] ?? 'n/a'));
	error_log($msg);
	$apiErrors[] = $msg;
}
if ($response2 === false || ($curl_info2['http_code'] ?? 0) >= 400) {
	$msg = 'FortiGate API error (device/query fg1): ' . ($curl_err2 ?: 'HTTP ' . ($curl_info2['http_code'] ?? 'n/a'));
	error_log($msg);
	$apiErrors[] = $msg;
}
if ($response3 === false || ($curl_info3['http_code'] ?? 0) >= 400) {
	$msg = 'FortiGate API error (device/query fg2): ' . ($curl_err3 ?: 'HTTP ' . ($curl_info3['http_code'] ?? 'n/a'));
	error_log($msg);
	$apiErrors[] = $msg;
}


$search = (string) $search;
$matches = array();
$matches2 = array();
$data4 = array();

// Build matches for authenticated users.
if (!empty($data) && $search !== '') {
	if ($isIp) {
		$matches = array_keys(array_column($data, 'ipaddr'), $search);
		$matches = array_flip($matches);
	} elseif ($searchRegex !== null) {
		$matches = preg_grep($searchRegex, array_column($data, 'username'));
	}
}


// Combine and normalize unauthenticated device lists.
$data2 = array_merge((array) $data2, (array) $data3);

if (!empty($data2)) {
	$i = 0;
	foreach ($data2 as $key3 => $d3) {
		if (!isset($d3->unauth_user)) {
			unset($data2[$key3]);
		} else {
			$data4[$i] = $d3;
			$i++;
		}
	}
	if ($search !== '') {
		if ($isIp) {
			$matches2 = array_keys(array_column($data4, 'ipv4_address'), $search);
			$matches2 = array_flip($matches2);
		} elseif ($searchRegex !== null) {
			$matches2 = preg_grep($searchRegex, array_column($data4, 'unauth_user'));
		}
	}
}

echo "<html><head><style>
table, th, td {
  border: 1px solid black; border-collapse: collapse; padding: 5px;
}
</style>";
echo "</head><body><br><br><table>";
if (!empty($apiErrors)) {
	echo "<p style=\"color:#b00020; font-weight:bold;\">No connection to FortiGate or API error. Check configuration and network.</p>";
	echo "<ul>";
	foreach ($apiErrors as $err) {
		echo "<li>" . htmlspecialchars($err, ENT_QUOTES, 'UTF-8') . "</li>";
	}
	echo "</ul>";
}
    echo "<tr>";
    echo "<th>Username</th>";
    echo "<th>Address IP</th>";
    echo "<th>Hostname</th>";
    echo "<th>Method</th>";
    echo "</tr>";


if (!empty($data)) {
foreach ($data as $key => $d) {
if (array_key_exists($key, $matches)) {
    echo "<tr style=\"background-color:#33FF99;\">";
      echo "<td>" . htmlspecialchars($d->username ?? '', ENT_QUOTES, 'UTF-8') . "</td>";
      echo "<td>" . htmlspecialchars($d->ipaddr ?? '', ENT_QUOTES, 'UTF-8') . "</td>";
      echo "<td></td>";	
      echo "<td>" . htmlspecialchars(($d->method ?? '') . " - " . ($d->server ?? ''), ENT_QUOTES, 'UTF-8') . "</td>";
    echo "</tr>";
}
}
}

if (!empty($data4)) {
foreach ($data4 as $key2 => $e) {
if (array_key_exists($key2, $matches2)) {
    echo "<tr style=\"background-color:#FFFF99;\">";
      echo "<td>" . htmlspecialchars($e->unauth_user ?? '', ENT_QUOTES, 'UTF-8') . "</td>";
      echo "<td>" . htmlspecialchars($e->ipv4_address ?? '', ENT_QUOTES, 'UTF-8') . "</td>";
      echo "<td>" . htmlspecialchars($e->hostname ?? '', ENT_QUOTES, 'UTF-8') . "</td>"; 
      echo "<td>FortiGate</td>";

    echo "</tr>";
}
}
}
echo "</table>";
}
?>
