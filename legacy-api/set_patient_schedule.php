<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: *");

if ($_SERVER["REQUEST_METHOD"] == "POST") {

  $headers = apache_request_headers();

  if(isset($headers['Authorization'])){
  $token = $headers['Authorization'];
  }

  	if ($token != 'Bearer eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9.eyJpc3MiOiJPbmxpbmUgSldUIEJ1aWxkZXIiLCJpYXQiOjE3MjkzMTk1MDAsImV4cCI6MTc2MDg1NTUwMCwiYXVkIjoid3d3LmV4YW1wbGUuY29tIiwic3ViIjoianJvY2tldEBleGFtcGxlLmNvbSIsIkdpdmVuTmFtZSI6IkpvaG5ueSIsIlN1cm5hbWUiOiJSb2NrZXQiLCJFbWFpbCI6Impyb2NrZXRAZXhhbXBsZS5jb20iLCJSb2xlIjpbIk1hbmFnZXIiLCJQcm9qZWN0IEFkbWluaXN0cmF0b3IiXX0.73yulxFZZVxnx-Pi0q7VAlw4d2Q5phHZ3IJouKkvaG0') {
      	echo 'Access denied...';
  		exit();
    }


$visit_date = isset($_POST['visit_date']) ? $_POST['visit_date'] : '0001-01-01 00:00:00';
$visit_duration = isset($_POST['visit_duration']) ? $_POST['visit_duration'] : '30';
$type_of_visit_id = isset($_POST['type_of_visit_id']) ? $_POST['type_of_visit_id'] : '1';
$type_of_visit = isset($_POST['type_of_visit']) ? $_POST['type_of_visit'] : '';
$patient_ssn = isset($_POST['patient_ssn']) ? $_POST['patient_ssn'] : '';
$patient_document = isset($_POST['patient_document']) ? $_POST['patient_document'] : '';
$patient_name = isset($_POST['patient_name']) ? $_POST['patient_name'] : '';
$patient_surname = isset($_POST['patient_surname']) ? $_POST['patient_surname'] : '';
$patient_middlename = isset($_POST['patient_middlename']) ? $_POST['patient_middlename'] : '';
$patient_birthday = isset($_POST['patient_birthday']) ? $_POST['patient_birthday'] : '0001-01-01';
$patient_gender = isset($_POST['patient_gender']) ? $_POST['patient_gender'] : '';
$patient_phone_mobile = isset($_POST['patient_phone_mobile']) ? $_POST['patient_phone_mobile'] : '';
$patient_mail = isset($_POST['patient_mail']) ? $_POST['patient_mail'] : '';
$complaints = isset($_POST['complaints']) ? $_POST['complaints'] : '';
$insurance_id = isset($_POST['insurance_id']) ? $_POST['insurance_id'] : '0';
$insurance_name = isset($_POST['insurance_name']) ? $_POST['insurance_name'] : '';
$insurance_policy_no = isset($_POST['insurance_policy_no']) ? $_POST['insurance_policy_no'] : '';
$department_id = isset($_POST['department_id']) ? $_POST['department_id'] : '';
$department_name = isset($_POST['department_name']) ? $_POST['department_name'] : '';
$doctor_id = isset($_POST['doctor_id']) ? $_POST['doctor_id'] : '0';
$doctor_name = isset($_POST['doctor_name']) ? $_POST['doctor_name'] : '';
$doctor_ssn = isset($_POST['doctor_ssn']) ? $_POST['doctor_ssn'] : '';
$note = isset($_POST['note']) ? $_POST['note'] : '';
$have_a_referral = isset($_POST['have_a_referral']) ? $_POST['have_a_referral'] : '0';
$payment_type_id = isset($_POST['payment_type_id']) ? $_POST['payment_type_id'] : '3';


  if (isset($_POST['services'])) {$services = $_POST['services'];}

  $services = str_replace('\"', '"', $services);
  $ServiceList_array = json_decode($services, true);
  $jsonWithoutSlashes = json_encode($ServiceList_array);


	$payment_type_name = '';

	$branch_office_id = isset($_POST['branch_office_id']) ? $_POST['branch_office_id'] : '0';
	$branch_office = '';

  $visit_date_end = strtotime($visit_date . ' + ' . $visit_duration . ' minute');
  $visit_date_end = date('Y-m-d H:i:s', $visit_date_end);

function getConnection() {
    $dbConfig = include('config.php');

    $connection = @new mysqli(
        $dbConfig['host'],
        $dbConfig['username'],
        $dbConfig['password'],
        $dbConfig['database'],
        $dbConfig['port']
    );


	if ($connection->connect_error) {
		http_response_code(403);
		echo 'The server is not available.';
  		exit();
}

	if (mysqli_connect_errno()) {
		http_response_code(403);
      	echo 'The server is not available...';
  		exit();
	}

    if (!$connection->set_charset("utf8")) {
		http_response_code(403);
      	echo 'Access denied...';
  		exit();
    }

		return $connection;
}


$unique_jitsi = substr(uniqid('', true), -8);

$JitsiURL='https://jitsi.riot.im//' . $unique_jitsi . '#userInfo.displayName="MedCard"&config.toolbarButtons=["microphone","camera","desktop","chat","raisehand","participants-pane","tileview","toggle-camera","hangup","videoquality","fullscreen","closedcaptions","recording","highlight","noisesuppression","whiteboard","etherpad","select-background","dock-iframe","settings","stats","shortcuts","embedmeeting","feedback"]&config.prejoinConfig.enabled=false&config.faceLandmarks.enableFaceCentering=false&config.disableTileEnlargement=true&config.disableInviteFunctions=true&config.defaultLaunchInBrowserOnMobile=true&config.disableDeepLinking=true&config.notifications=[]';

// BEGIN availability
// Checks a visit against the doctor's weekly work schedule.
//   $rows       array of array(days_of_the_week, work_start_min, work_end_min, break_start_min|null, break_min)
//   $weekday    1 = Monday ... 7 = Sunday
//   $start_min / $end_min  visit start and end as minutes since midnight (same day)
// Returns '' if the time fits, otherwise 'not_working_day', 'outside_work_hours' or 'break'.
// A doctor without any schedule rows is not restricted (work time is not configured for them).
function work_time_reason($rows, $weekday, $start_min, $end_min) {
  if (count($rows) === 0) { return ''; }
  $reason = 'not_working_day';
  foreach ($rows as $r) {
    $days = array_map('intval', array_map('trim', explode(',', (string)$r[0])));
    if (!in_array($weekday, $days)) { continue; }
    if ($start_min < $r[1] || $end_min > $r[2]) { if ($reason === 'not_working_day') { $reason = 'outside_work_hours'; } continue; }
    if ($r[3] !== null && $r[4] > 0 && $start_min < $r[3] + $r[4] && $end_min > $r[3]) { $reason = 'break'; continue; }
    return '';
  }
  return $reason;
}
// END availability

// Returns '' if the doctor is free for [$visit_date, $visit_date_end), otherwise the reason:
// not_working_day, outside_work_hours, break, blocked or booked.
function doctor_unavailable_reason($conn, $doctor_ssn, $visit_date, $visit_date_end) {
  $start_ts = strtotime($visit_date);
  $end_ts = strtotime($visit_date_end);
  if ($doctor_ssn === '' || $start_ts === false || $end_ts === false || $end_ts <= $start_ts) { return ''; }
  $start = date('Y-m-d H:i:s', $start_ts);
  $end = date('Y-m-d H:i:s', $end_ts);

  // Work time (only when the visit starts and ends on the same day).
  $rows = array();
  $stmt = $conn->prepare("SELECT days_of_the_week, work_start, work_end, break_start, break_duration FROM dst_doctors_work_schedule WHERE doctor_ssn = ?");
  if ($stmt) {
    $stmt->bind_param("s", $doctor_ssn);
    $stmt->execute();
    $stmt->bind_result($days, $ws, $we, $bs, $bd);
    while ($stmt->fetch()) {
      $m = function($t) { if ($t === null || $t === '') { return null; } $p = explode(':', $t); return ((int)$p[0]) * 60 + (int)(isset($p[1]) ? $p[1] : 0); };
      $wsm = $m($ws); $wem = $m($we);
      if ($wsm === null || $wem === null) { continue; }
      $rows[] = array($days, $wsm, $wem, $m($bs), (int)$bd);
    }
    $stmt->close();
  }
  if (date('Y-m-d', $start_ts) !== date('Y-m-d', $end_ts - 1)) {
    if (count($rows) > 0) { return 'outside_work_hours'; }
  } else {
    $day_start = strtotime(date('Y-m-d', $start_ts) . ' 00:00:00');
    $reason = work_time_reason($rows, (int)date('N', $start_ts), (int)(($start_ts - $day_start) / 60), (int)(($end_ts - $day_start) / 60));
    if ($reason !== '') { return $reason; }
  }

  // Blocked time.
  $stmt = $conn->prepare("SELECT COUNT(*) FROM dst_doctors_blocked_time WHERE doctor_ssn = ? AND visible = 1 AND block_start < ? AND block_end > ?");
  if ($stmt) {
    $stmt->bind_param("sss", $doctor_ssn, $end, $start);
    $stmt->execute();
    $stmt->bind_result($n);
    $stmt->fetch();
    $stmt->close();
    if ($n > 0) { return 'blocked'; }
  }

  // Other visits (not cancelled, not completed). A visit lasts from visit_date for `duration` minutes (30 if empty).
  $stmt = $conn->prepare("SELECT COUNT(*) FROM dst_patient_schedule WHERE doctor_ssn = ? AND visible = 1 AND completed_by = 0 AND cancelled_by = 0 AND (status IS NULL OR status <> 'Canceled') AND visit_date < ? AND DATE_ADD(visit_date, INTERVAL IF(duration > 0, duration, 30) MINUTE) > ?");
  if ($stmt) {
    $stmt->bind_param("sss", $doctor_ssn, $end, $start);
    $stmt->execute();
    $stmt->bind_result($n2);
    $stmt->fetch();
    $stmt->close();
    if ($n2 > 0) { return 'booked'; }
  }
  return '';
}

$conn = getConnection();

$doctor_id_query = "SELECT user_id as doctor_id FROM dst_hospital_users_list WHERE user_ssn = '$doctor_ssn' AND enabled = 1";
$result = mysqli_query($conn, $doctor_id_query);

if ($row = mysqli_fetch_assoc($result)) {
	$doctor_id = $row['doctor_id'];
} else {
	$doctor_id = '0';
}

$branch_office_query = "SELECT text_am as branch_office FROM structure_branch_list WHERE id = '$branch_office_id' AND visible = 1";
$branch_result = mysqli_query($conn, $branch_office_query);

if ($branch_row = mysqli_fetch_assoc($branch_result)) {
	$branch_office = $branch_row['branch_office'];
} else {
	$branch_office = '';
}

// The doctor must be free at this time: working day and hours, not in the break, not blocked, not booked.
// The lock makes two simultaneous requests for the same doctor wait for each other (released when the script ends).
$lock_name = 'visit_' . md5($doctor_ssn);
$lock = $conn->prepare("SELECT GET_LOCK(?, 5)");
if ($lock) { $lock->bind_param("s", $lock_name); $lock->execute(); $lock->close(); }
$unavailable = doctor_unavailable_reason($conn, $doctor_ssn, $visit_date, $visit_date_end);
if ($unavailable !== '') {
  header('Content-type: application/json');
  http_response_code(403);
  echo json_encode(array(array('status' => '0', 'message' => 'The doctor is not available at this time', 'reason' => $unavailable)), JSON_UNESCAPED_UNICODE);
  $conn->close();
  exit();
}

     $Sql_Query = "INSERT INTO dst_patient_schedule(created_date, visit_date, visit_date_end, duration, type_of_visit_id, type_of_visit, visit_id, patient_ssn, patient_document, patient_name, patient_surname, patient_middlename, patient_birthday, patient_gender, patient_phone_mobile, patient_mail, complaints, insurance_id, insurance_name, insurance_policy_no, department_id, department_name, doctor_id, doctor_name, doctor_ssn, is_mobile, tele_consultation_url, note, have_a_referral, write_by, payment_type_id, payment_type_name, branch_office_id, branch_office) VALUES(NOW(), '$visit_date', '$visit_date_end', '$visit_duration', '$type_of_visit_id', '$type_of_visit', (SELECT CONCAT(date_format(NOW(),'%y'),'0', (SELECT COUNT(id) + 1 FROM dst_patient_schedule as visit_dst_patient_schedule  WHERE date_format(created_date,'%y') = date_format(NOW(),'%y'))) AS VisitNumber), '$patient_ssn', '$patient_document', '$patient_name', '$patient_surname', '$patient_middlename', '$patient_birthday', '$patient_gender', '$patient_phone_mobile', '', '$complaints', '$insurance_id', '$insurance_name', '$insurance_policy_no', '$department_id', '$department_name', '$doctor_id', '$doctor_name', '$doctor_ssn', '1', '$JitsiURL', '$note', '$have_a_referral', '0', '$payment_type_id', '$payment_type_name', '$branch_office_id', '$branch_office')";

 	$dst_patient_schedule = array();
	header('Content-type: application/json');

	if(mysqli_query($conn,$Sql_Query))
	{
		$last_id = $conn->insert_id;

        $stmt = $conn->prepare("INSERT INTO dst_patient_schedule_sublist (schedule_id, service_id, service_name) VALUES (?,?,?)");
        $stmt->bind_param("sss", $schedule_id, $service_id, $service_name);

if (is_array($ServiceList_array) && !empty($ServiceList_array)) {
    foreach ($ServiceList_array as $s_item) {
        if (isset($s_item['service_id']) && isset($s_item['service_name'])) {
            $schedule_id = $last_id;
            $service_id = $s_item['service_id'];
            $service_name = $s_item['service_name'];

            $stmt->execute();
        }
    }
}
		$temp = array();
		$temp['status'] = '1';
		$temp['message'] = 'Registration Successfully';
		$temp['row_id'] = $last_id;
		$temp['branch_office_id'] = $branch_office_id;
		$temp['branch_office'] = $branch_office;
		array_push($dst_patient_schedule, $temp);
		echo json_encode($dst_patient_schedule,JSON_UNESCAPED_UNICODE);
	}
	else
	{
 		$temp = array();
	    $temp['status'] = '0';
		$temp['message'] = 'Something went wrong';
	    http_response_code(403);
	    array_push($dst_patient_schedule, $temp);
		echo json_encode($dst_patient_schedule,JSON_UNESCAPED_UNICODE);
	}

	$conn->close();

}
Else
{
	echo 'Access denied...';
    exit();
}
?>
