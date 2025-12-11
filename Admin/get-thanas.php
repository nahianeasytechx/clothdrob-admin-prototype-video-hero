<?php
header('Content-Type: application/json');
$thanas = json_decode(file_get_contents('js/thana.json'), true)['data'];

$district_id = isset($_GET['district_id']) ? intval($_GET['district_id']) : 0;

if ($district_id > 0) {
    $filtered_thanas = array_filter($thanas, function($t) use ($district_id) {
        return $t['district_id'] == $district_id;
    });
    echo json_encode(array_values($filtered_thanas));
} else {
    echo json_encode([]);
}
?>