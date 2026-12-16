<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET");
header("Access-Control-Allow-Headers: *");

// BEGIN slots
// Builds the free time slots of one doctor for one day.
//   $date       'YYYY-MM-DD'
//   $schedules  work rows for that weekday: array(work_start_min, work_end_min, break_start_min|null, break_min, duration_min)
//   $busy       blocked times and booked visits: array(array(start_ts, end_ts), ...)
//   $now_ts     slots that start before this moment are not offered
// Returns array(array('start' => 'HH:MM', 'end' => 'HH:MM'), ...) sorted by time, without duplicates.
function build_free_slots($date, $schedules, $busy, $now_ts) {
  $slots = array();
  foreach ($schedules as $sc) {
    list($ws, $we, $bs, $bd, $dur) = $sc;
    if ($dur <= 0 || $we <= $ws) { continue; }
    for ($m = $ws; $m + $dur <= $we; $m += $dur) {
      $e = $m + $dur;
      if ($bs !== null && $bd > 0 && $m < $bs + $bd && $e > $bs) { continue; }
      $start_ts = strtotime(sprintf('%s %02d:%02d:00', $date, intdiv($m, 60), $m % 60));
      $end_ts = $start_ts + $dur * 60;
      if ($start_ts < $now_ts) { continue; }
      $taken = false;
      foreach ($busy as $b) {
        if ($b[0] < $end_ts && $b[1] > $start_ts) { $taken = true; break; }
      }
      if ($taken) { continue; }
      $key = sprintf('%02d:%02d', intdiv($m, 60), $m % 60);
      $slots[$key] = array('start' => $key, 'end' => sprintf('%02d:%02d', intdiv($e, 60), $e % 60));
    }
  }
  ksort($slots);
  return array_values($slots);
}
// END slots

// Converts 'HH:MM:SS' to minutes since midnight (null if empty).
function time_to_minutes($t) {
  if ($t === null || $t === '') { return null; }
  $p = explode(':', $t);
  return ((int)$p[0]) * 60 + (int)(isset($p[1]) ? $p[1] : 0);
}

if ($_SERVER["REQUEST_METHOD"] == "GET") {

  $headers = apache_request_headers();

  if(isset($headers['Authorization'])){
  $token = $headers['Authorization'];
  }

  if ($token != 'Bearer eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9.eyJpc3MiOiJPbmxpbmUgSldUIEJ1aWxkZXIiLCJpYXQiOjE3MjkzMTk1MDAsImV4cCI6MTc2MDg1NTUwMCwiYXVkIjoid3d3LmV4YW1wbGUuY29tIiwic3ViIjoianJvY2tldEBleGFtcGxlLmNvbSIsIkdpdmVuTmFtZSI6IkpvaG5ueSIsIlN1cm5hbWUiOiJSb2NrZXQiLCJFbWFpbCI6Impyb2NrZXRAZXhhbXBsZS5jb20iLCJSb2xlIjpbIk1hbmFnZXIiLCJQcm9qZWN0IEFkbWluaXN0cmF0b3IiXX0.73yulxFZZVxnx-Pi0q7VAlw4d2Q5phHZ3IJouKkvaG0') {
      echo 'Access denied...';
      exit();
  }

  $doctor_ssn = isset($_GET['doctor_ssn']) ? $_GET['doctor_ssn'] : '';
  $date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
  $date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';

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
  function valid_date($d) {
    return preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && checkdate((int)substr($d, 5, 2), (int)substr($d, 8, 2), (int)substr($d, 0, 4));
  }

  if ($doctor_ssn === '') { fail('Parameters are incorrect, doctor_ssn is required'); }
  if ($date_from !== '' && !valid_date($date_from)) { fail('Parameters are incorrect, date_from must be YYYY-MM-DD'); }
  if ($date_to !== '' && !valid_date($date_to)) { fail('Parameters are incorrect, date_to must be YYYY-MM-DD'); }

  $conn = getConnection();

  // "Now" comes from the database so slots are compared in the hospital's own clock.
  $res = $conn->query("SELECT DATE_FORMAT(NOW(), '%Y-%m-%d %H:%i:%s')");
  $r = $res ? $res->fetch_row() : null;
  $now_str = $r ? $r[0] : date('Y-m-d H:i:s');
  $now_ts = strtotime($now_str);

  if ($date_from === '') { $date_from = substr($now_str, 0, 10); }
  if ($date_to === '') { $date_to = date('Y-m-d', strtotime($date_from . ' +13 days')); }
  if ($date_to < $date_from) { fail('Parameters are incorrect, date_to is before date_from'); }
  if (strtotime($date_to) - strtotime($date_from) > 30 * 86400) { fail('Parameters are incorrect, the range is limited to 31 days'); }

  $range_start = $date_from . ' 00:00:00';
  $range_end = date('Y-m-d', strtotime($date_to . ' +1 day')) . ' 00:00:00';

  // 1. Working hours by weekday (1 = Monday ... 7 = Sunday). days_of_the_week may hold one day or a list "1,2,3".
  $by_weekday = array();
  $stmt = $conn->prepare("SELECT days_of_the_week, work_start, work_end, break_start, break_duration, duration_of_admission FROM dst_doctors_work_schedule WHERE doctor_ssn = ?");
  $stmt->bind_param("s", $doctor_ssn);
  $stmt->execute();
  $stmt->bind_result($days, $work_start, $work_end, $break_start, $break_duration, $duration_of_admission);
  while ($stmt->fetch()) {
    $ws = time_to_minutes($work_start);
    $we = time_to_minutes($work_end);
    if ($ws === null || $we === null) { continue; }
    $one = array($ws, $we, time_to_minutes($break_start), (int)$break_duration, (int)$duration_of_admission);
    foreach (explode(',', (string)$days) as $d) {
      $d = (int)trim($d);
      if ($d >= 1 && $d <= 7) { $by_weekday[$d][] = $one; }
    }
  }
  $stmt->close();

  // 2. Busy intervals: blocked time and booked (not cancelled, not completed) visits.
  $busy = array();
  $stmt = $conn->prepare("SELECT block_start, block_end FROM dst_doctors_blocked_time WHERE doctor_ssn = ? AND visible = 1 AND block_end > ? AND block_start < ?");
  $stmt->bind_param("sss", $doctor_ssn, $range_start, $range_end);
  $stmt->execute();
  $stmt->bind_result($b_start, $b_end);
  while ($stmt->fetch()) { $busy[] = array(strtotime($b_start), strtotime($b_end)); }
  $stmt->close();

  // A visit lasts from visit_date for `duration` minutes (30 if empty). visit_date_end is not used because
  // set_patient_schedule_update changes visit_date only and leaves visit_date_end at the old value.
  $stmt = $conn->prepare("SELECT visit_date, DATE_ADD(visit_date, INTERVAL IF(duration > 0, duration, 30) MINUTE) AS visit_end FROM dst_patient_schedule WHERE doctor_ssn = ? AND visible = 1 AND completed_by = 0 AND cancelled_by = 0 AND (status IS NULL OR status <> 'Canceled') AND DATE_ADD(visit_date, INTERVAL IF(duration > 0, duration, 30) MINUTE) > ? AND visit_date < ?");
  $stmt->bind_param("sss", $doctor_ssn, $range_start, $range_end);
  $stmt->execute();
  $stmt->bind_result($v_start, $v_end);
  while ($stmt->fetch()) { $busy[] = array(strtotime($v_start), strtotime($v_end)); }
  $stmt->close();

  // 3. Day by day.
  $result = array();
  for ($ts = strtotime($date_from); $ts <= strtotime($date_to); $ts += 86400) {
    $date = date('Y-m-d', $ts);
    $weekday = (int)date('N', $ts);
    if (!isset($by_weekday[$weekday])) { continue; }
    $slots = build_free_slots($date, $by_weekday[$weekday], $busy, $now_ts);
    if (count($slots) === 0) { continue; }
    $result[] = array('date' => $date, 'weekday' => $weekday, 'doctor_ssn' => $doctor_ssn, 'slots' => $slots);
  }

  header('Content-type: application/json');
  echo json_encode($result, JSON_UNESCAPED_UNICODE);

  $conn->close();

}
Else
{
  echo 'Access denied...';
  exit();
}
?>
