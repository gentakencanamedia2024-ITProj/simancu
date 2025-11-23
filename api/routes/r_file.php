<?php
/**
 * Validasi
 * @param  array $data
 * @param  array $custom
 * @return array
 */
function validasi($data, $custom = array())
{
    $validasi = array(        
    );
    $cek = validate($data, $validasi, $custom);
    return $cek;
}

$app->get('/r_file/index', function ($request, $response) {
    $params = $_REQUEST;
    $db     = $this->db;
    $db->select("r_file.*, karyawan.nama as nama_karyawan")
    ->from("r_file")
    ->join("left join", "karyawan", "karyawan.id = r_file.karyawan_id")
    ->where("r_file.karyawan_id", '=' , $params['id']);

    $models = $db->findAll();

    foreach ($models as $key => $value) {
        $value->filepath_file = site_url() . '../img/riwayat_file/' . $value->karyawan_id . '/' . $value->nama;
        $value->created_at = date("Y-m-d", $value->created_at);
    }
    return successResponse($response, $models);
});
