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

  // hospital_id is kept for compatibility with the multi-hospital version; this database serves one hospital.
  $hospital_id = isset($_POST['hospital_id']) ? $_POST['hospital_id'] : '1';
  $patient_ssn = isset($_POST['patient_ssn']) ? $_POST['patient_ssn'] : '';
  $patient_name = isset($_POST['patient_name']) ? $_POST['patient_name'] : '';
  $patient_surname = isset($_POST['patient_surname']) ? $_POST['patient_surname'] : '';
  $patient_middlename = isset($_POST['patient_middlename']) ? $_POST['patient_middlename'] : '';
  $patient_birthday = isset($_POST['patient_birthday']) ? $_POST['patient_birthday'] : '';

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

    if (!$connection->set_charset("utf8")) {
        http_response_code(403);
        echo 'Access denied...';
        exit();
    }

    return $connection;
}

function fail($message) {
    http_response_code(403);
    header('Content-type: application/json');
    echo json_encode(array(array('status' => '0', 'message' => $message)), JSON_UNESCAPED_UNICODE);
    exit();
}

  // The patient is found by SSN, or by name + surname + middle name + birthday.
  $has_name = ($patient_name !== '' && $patient_surname !== '' && $patient_birthday !== '');
  if ($patient_ssn === '' && !$has_name) {
    fail('Parameters are incorrect, send patient_ssn or patient_name + patient_surname + patient_birthday');
  }

  $conn = getConnection();

  $stmt = $conn->prepare("SELECT id, '1' AS hospital_id, 'Hospital Name' AS hospital_name, created_date, visit_date, visit_date_end, type_of_visit_id, type_of_visit, visit_id, patient_ssn, patient_document, patient_name, patient_surname, patient_middlename, patient_birthday, patient_gender, patient_phone_mobile, patient_mail, patient_alergy, complaints, insurance_id, insurance_name, insurance_policy_no, global_service_id, global_service_name, department_id, department_name, doctor_id, doctor_name, doctor_ssn, payment_type_id, payment_type_name, branch_office_id, branch_office, visit_confirmed_date, is_mobile, tele_consultation_url, note, have_a_referral, service_price, transaction_number, payment_status_id, payment_refused, status FROM dst_patient_schedule WHERE visible = 1 AND ((patient_ssn = ? AND patient_ssn != '') OR (patient_name = ? AND patient_surname = ? AND patient_middlename = ? AND DATE_FORMAT(patient_birthday, '%Y-%m-%d') = ?)) ORDER BY visit_date DESC");
  if (!$stmt) { fail('Something went wrong'); }
  $stmt->bind_param("sssss", $patient_ssn, $patient_name, $patient_surname, $patient_middlename, $patient_birthday);
  $stmt->execute();

  // Bind the result columns by name (works without mysqlnd).
  $meta = $stmt->result_metadata();
  $row = array();
  $bind = array();
  while ($field = $meta->fetch_field()) { $bind[] = &$row[$field->name]; }
  call_user_func_array(array($stmt, 'bind_result'), $bind);

  $keys = array('id', 'hospital_id', 'hospital_name', 'created_date', 'visit_date', 'visit_date_end', 'visit_id', 'type_of_visit_id', 'type_of_visit', 'patient_ssn', 'patient_document', 'patient_name', 'patient_surname', 'patient_middlename', 'patient_birthday', 'patient_gender', 'patient_phone_mobile', 'patient_mail', 'patient_alergy', 'complaints', 'insurance_id', 'insurance_name', 'insurance_policy_no', 'global_service_id', 'global_service_name', 'department_id', 'department_name', 'doctor_id', 'doctor_name', 'doctor_ssn', 'payment_type_id', 'payment_type_name', 'branch_office_id', 'branch_office', 'visit_confirmed_date', 'is_mobile', 'tele_consultation_url', 'note', 'have_a_referral', 'service_price', 'transaction_number', 'payment_status_id', 'payment_refused', 'status');

  $dst_patient_schedule = array();
  header('Content-type: application/json');

  while ($stmt->fetch()) {
    $temp = array();
    foreach ($keys as $k) { $temp[$k] = $row[$k]; }
    $temp['hospital_id'] = $hospital_id;
    array_push($dst_patient_schedule, $temp);
  }
  echo json_encode($dst_patient_schedule, JSON_UNESCAPED_UNICODE);

  $stmt->close();
  $conn->close();

}
Else
{
  echo 'Access denied...';
  exit();
}
?>
