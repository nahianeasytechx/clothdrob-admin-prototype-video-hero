<?php
header('Content-Type: application/json');
$districts = json_decode(file_get_contents('js/district.json'), true)['data'];

$division_id = isset($_GET['division_id']) ? intval($_GET['division_id']) : 0;

if ($division_id > 0) {
    $filtered_districts = array_filter($districts, function($d) use ($division_id) {
        return $d['division_id'] == $division_id;
    });
    echo json_encode(array_values($filtered_districts));
} else {
    echo json_encode([]);
}
?>