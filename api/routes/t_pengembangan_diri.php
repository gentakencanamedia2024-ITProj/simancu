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
        'jabatan_id' => 'required',
        'total_bulan' => 'required',
        'alasan' => 'required',
    );

    GUMP::set_field_name("jabatan_id", "Jabatan");
    GUMP::set_field_name("total_bulan", "Total Pencapaian");
    GUMP::set_field_name("alasan", "Alasan");
    $cek = validate($data, $validasi, $custom);
    return $cek;
}

$app->get('/t_pengembangan_diri/index', function ($request, $response) {
    $params = $_REQUEST;
    $db     = $this->db;
    $db->select("t_pengembangan_diri.*, m_jabatan.id as id_jabatan, m_jabatan.nama as nama_jabatan")
        ->from('t_pengembangan_diri')
        ->join("LEFT JOIN", "m_jabatan", "m_jabatan.id = t_pengembangan_diri.jabatan_id")
        ->where('t_pengembangan_diri.karyawan_id', '=', $params['id'])
        ->orderBy('id desc');
    $models = $db->findAll();
    foreach ($models as $key => $value) {
        $value->jabatan_id = ['id' => $value->id_jabatan, 'nama' => $value->nama_jabatan];
    }
    return successResponse($response, $models);
});

/**
 * Save t Pengembangan Diri
 */
$app->post("/t_pengembangan_diri/save", function ($request, $response) {
    $data     = $request->getParams();
    $db       = $this->db;
    $validasi = validasi($data);
    if ($validasi !== true) {
        return unprocessResponse($response, $validasi);
    }
    try {
        $data['jabatan_id'] = !empty($data['jabatan_id']['id']) ? $data['jabatan_id']['id'] : null;
        if (isset($data["id"])) {
            $model = $db->update("t_pengembangan_diri", $data, ["id" => $data["id"]]);
        } else {
            $model = $db->insert("t_pengembangan_diri", $data);
        }
        return successResponse($response, $model);
    } catch (Exception $e) {
        return unprocessResponse($response, ["terjadi masalah pada server"]);
    }
    
});

/**
 * delete r Pengembangan Diri
 */
$app->get('/t_pengembangan_diri/delete', function ($request, $response) {
    $data     = $request->getParams();
    $db = $this->db;
    try {
        $delete = $db->delete('t_pengembangan_diri', array('id' => $data['id']));
        return successResponse($response, ['data berhasil dihapus']);
    } catch (Exception $e) {
        return unprocessResponse($response, ['data gagal dihapus']);
    }
});

/**
 * Ambil Semua Pengembangan Diri deleted 0
 */
$app->get("/t_pengembangan_diri/get_m_jabatan", function ($request, $response) {
    $params = $request->getParams();
    $db = $this->db;
    $db->select("*")
        ->from("m_jabatan")
        ->where('is_deleted', '=', 0);
    $models = $db->findAll();
    return successResponse($response, $models);
});

/**
 * Ambil Semua Pengembangan Diri deleted 0 berdasarkan jabatan
 */
$app->get("/t_pengembangan_diri/get_jobdesk", function ($request, $response) {
    $params = $request->getParams();
    $db = $this->db;
    $db->select("m_standart_jabatan.keterangan, m_standart_jabatan.pelatihan_id, m_pelatihan.nama as nama_pelatihan")
        ->from("m_standart_jabatan")
        ->join("LEFT JOIN", "m_pelatihan", "m_pelatihan.id = m_standart_jabatan.pelatihan_id")
        ->where('jabatan_id', '=', $params['id']);
    $models = $db->findAll();
    foreach ($models as $key => $value) {
        if(!empty($value->pelatihan_id)){
            $value->nama_pelatihan = 'Mengikuti Pelatihan '. '-' .$value->nama_pelatihan;
        }else{
            $value->nama_pelatihan = 'Tidak ada pelatihan khusus';
        }
    }
    return successResponse($response, $models);
});

/**
 * Ambil Semua Pengembangan Diri deleted 0 Semua
 */
$app->get("/t_pengembangan_diri/get_jobdeskall", function ($request, $response) {
    $params = $request->getParams();
    $db = $this->db;
    $db->select("m_standart_jabatan.keterangan, m_standart_jabatan.pelatihan_id, m_pelatihan.nama as nama_pelatihan,m_jabatan.nama as nama_jabatan, m_jabatan.id as id_jabatan, m_pekerjaan.keterangan as nama_jobdesk")
        ->from("m_standart_jabatan")
        ->join("LEFT JOIN", "m_jabatan", "m_jabatan.id = m_standart_jabatan.jabatan_id")
        ->join("LEFT JOIN", "m_pelatihan", "m_pelatihan.id = m_standart_jabatan.pelatihan_id")
        ->join("LEFT JOIN", "m_pekerjaan", "m_pekerjaan.jabatan_id = m_jabatan.id");
    $models = $db->findAll();
    

    $arr_data = [];
    foreach ($models as $key => $value) {
        $arr_data[$value->id_jabatan]["nama_jabatan"] = $value->nama_jabatan;
        if (isset($value->nama_jobdesk) && !empty($value->nama_jobdesk)) {
            $arr_data[$value->id_jabatan]["jobdesk"][] = $value->nama_jobdesk; 
        }

        if (isset($value->keterangan) && !empty($value->keterangan)) {
            $arr_data[$value->id_jabatan]["standart"][] = $value->keterangan; 
        }
    }

    return successResponse($response, $arr_data);
});