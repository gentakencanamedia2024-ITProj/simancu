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

$app->get('/r_jabatan/index', function ($request, $response) {
    $params = $_REQUEST;
    $db     = $this->db;
    $db->select("r_jabatan.*, karyawan.nama as nama_karyawan, m_so.nama as nama_so, m_jabatan.nama as nama_jabatan")
    ->from("r_jabatan")
    ->join("left join", "karyawan", "karyawan.id = r_jabatan.karyawan_id")
    ->join("left join", "m_so", "m_so.id = r_jabatan.m_so_id")
    ->join("left join", "m_jabatan", "m_jabatan.id = r_jabatan.m_jabatan_id")
    ->where("r_jabatan.karyawan_id", '=' , $params['id'])
    ->andWhere('r_jabatan.status', '=', 'SK');

    $models = $db->findAll();
    return successResponse($response, $models);
});
