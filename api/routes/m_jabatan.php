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
        "kode"  => "required",
        "nama"  => "required",
    );
    GUMP::set_field_name("kode", "Kode Jabatan");
    GUMP::set_field_name("nama", "Nama Jabatan");
    $cek = validate($data, $validasi, $custom);
    return $cek;
}
/**
 * Ambil semua m jabatan
 */
$app->get("/m_jabatan/index", function ($request, $response) {
    $params = $request->getParams();
    $db     = $this->db;
    $db->select("*")
    ->from("m_jabatan");
    /**
     * Filter
     */
    if (isset($params["filter"])) {
        $filter = (array) json_decode($params["filter"]);
        foreach ($filter as $key => $val) {
            $db->where($key, "LIKE", $val);
        }
    }
    /**
     * Set Sort
     */
    if (isset($params['sort'])) {
        $sort = $params['sort'];
        if (isset($params['order'])) {
            if ($params['order'] == "false") {
                $sort.=" ASC";
            } else {
                $sort.=" DESC";
            }
        }
        $db->orderBy($sort);
    }
    /**
     * Set limit dan offset
     */
    if (isset($params["limit"]) && !empty($params["limit"])) {
        $db->limit($params["limit"]);
    }
    if (isset($params["offset"]) && !empty($params["offset"])) {
        $db->offset($params["offset"]);
    }
    $models    = $db->findAll();
    $totalItem = $db->count();
    return successResponse($response, ["list" => $models, "totalItems" => $totalItem]);
});
/**
 * Save m jabatan
 */
$app->post("/m_jabatan/save", function ($request, $response) {
    $data     = $request->getParams();
    // print_r($data);die();
    $db       = $this->db;
    $validasi = validasi($data['form']);
    if ($validasi !== true) {
        return unprocessResponse($response, $validasi);
    }  
    try {
        if (isset($data["form"]["id"])) {
            $model = $db->update("m_jabatan", $data['form'], ["id" => $data["form"]["id"]]);
        }else{
            $model = $db->insert("m_jabatan", $data['form']);
        }

        if (!empty($data['detPekerjaan'])) {
            foreach ($data['detPekerjaan'] as $vals) {
                $vals['jabatan_id'] = $model->id;
                if (!empty($vals["keterangan"])) {
                    if(isset($vals['id'])){
                        $models = $db->update('m_pekerjaan', $vals,array('id' => $vals['id']));
                    }else {
                        $models = $db->insert('m_pekerjaan', $vals);

                    }
                }
            }
        }            

        if (!empty($data['detStandard'])) {

            foreach ($data['detStandard'] as $key => $value) {
                $detStandard['jabatan_id'] = $model->id;
                $detStandard['pelatihan_id'] = !empty($value['pelatihan']['id']) ? $value['pelatihan']['id'] : null;
                $detStandard['keterangan'] = !empty($value['keterangan']) ? $value['keterangan'] : null;
                if (!empty($value["keterangan"])) {
                    if(isset($value['id'])){
                        $models = $db->update('m_standart_jabatan', $detStandard,array('id' => $value['id']));
                    }else {
                        $models = $db->insert('m_standart_jabatan', $detStandard);
                    }
                }
            }
        }
        if (!empty($data['detRkerja'])) {

            foreach ($data['detRkerja'] as $detRkerja) {
                $detRkerja['jabatan_id'] = $model->id;
                if (!empty($detRkerja["keterangan"])) {
                    if(isset($detRkerja['id'])){
                        $models = $db->update('m_rencana_kerja', $detRkerja,array('id' => $detRkerja['id']));
                    }else {

                        $models = $db->insert('m_rencana_kerja', $detRkerja);

                    }
                }
            }
        }
        return successResponse($response, $model);
    } catch (Exception $e) {
        return unprocessResponse($response, $e);
    }
});
/**
 * Save status m jabatan
 */
$app->post("/m_jabatan/saveStatus", function ($request, $response) {
    $data     = $request->getParams();
    $db       = $this->db;
    $validasi = validasi($data);
    if ($validasi !== true) {
        return unprocessResponse($response, $validasi);
    }
    $cek = $db->select("r_jabatan.*, karyawan.r_jabatan_id, karyawan.nama as nama_karyawan")
              ->from('karyawan')
              ->join("left join", "r_jabatan", "r_jabatan.id = karyawan.r_jabatan_id")
              ->where("r_jabatan.m_jabatan_id","=", $data['id'])
              ->limit(1)
              ->findAll();
    if (!empty($cek)) {
        return unprocessResponse($response, ["Jabatan sedang digunakan oleh " . $cek[0]->nama_karyawan] );
    }

    try {
        $model = $db->update("m_jabatan", $data, ["id" => $data["id"]]);
        return successResponse($response, $model);
    } catch (Exception $e) {
        return unprocessResponse($response, ["terjadi masalah pada server"]);
    }    
});

/**
 * Hapus Unker
 */
$app->post("/m_jabatan/delete", function ($request, $response) {
    $data = $request->getParams();
    $db = $this->db;
    try {
        $delete = $db->delete('m_pekerjaan', ["jabatan_id" => $data["id"]]);
        $deleted = $db->delete('m_standart_jabatan', ["jabatan_id" => $data["id"]]);
        $deletedrk = $db->delete('m_rencana_kerja', ["jabatan_id" => $data["id"]]);
        $model = $db->delete("m_jabatan", ["id" => $data["id"]]);
        return successResponse($response, $model);
    } catch (Exception $e) {
        return unprocessResponse($response, ["terjadi masalah pada server"]);
    }
    return unprocessResponse($response, $validasi);
});

/**
 * Hapus Pekerjaan Detail
 */
$app->delete('/m_jabatan/deleteDetail/{id}', function ($request, $response) {
    $db = $this->db;
    try {
        $delete = $db->delete('m_pekerjaan', array('id' => $request->getAttribute('id')));
        return successResponse($response, ['data berhasil dihapus']);
    } catch (Exception $e) {
        return unprocessResponse($response, ['data tidak bisa dihapus, data ini sedang digunakan master lain']);
    }
});
$app->delete('/m_jabatan/deleteDetailstd/{id}', function ($request, $response) {
    $db = $this->db;
    try {
        $delete = $db->delete('m_standart_jabatan', array('id' => $request->getAttribute('id')));
        return successResponse($response, ['data berhasil dihapus']);
    } catch (Exception $e) {
        return unprocessResponse($response, ['data tidak bisa dihapus, data ini sedang digunakan master lain']);
    }
});
$app->delete('/m_jabatan/deleteDetailrk/{id}', function ($request, $response) {
    $db = $this->db;
    try {
        $delete = $db->delete('m_rencana_kerja', array('id' => $request->getAttribute('id')));
        return successResponse($response, ['data berhasil dihapus']);
    } catch (Exception $e) {
        return unprocessResponse($response, ['data tidak bisa dihapus, data ini sedang digunakan master lain']);
    }
});
/**
 * Generate Kode Departemen
 */
$app->get("/m_jabatan/generate_kode", function($request, $response){
  $db = $this->db;
  $model  = $db->find("SELECT MAX(kode) as kode FROM m_jabatan");
  $kode   = generate_kode("JBT", $model->kode, 4);
  return json_encode(['kode' => $kode]);
});
/**
 * Ambil Semua pelatihan
 */
$app->get("/m_jabatan/listPelatihan", function ($request, $response) {
    $params = $request->getParams();
    $db = $this->db;
    $db->select("*")
    ->from("m_pelatihan")
    ->where("is_deleted", "=", 0);
    $models = $db->findAll();
    return successResponse($response, $models);
});

$app->post('/m_jabatan/detailJab', function ($request, $response) {
    $db = $this->db;
    $params = $request->getParams();
    $pekerjaan = $db->select('*')
    ->from('m_pekerjaan')
    ->where('jabatan_id', '=', $params['id'])
    ->findAll();
    
    $standart = $db->select('m_standart_jabatan.*, m_pelatihan.nama as nama_pelatihan')
    ->from('m_standart_jabatan')
    ->join("left join", "m_pelatihan", "m_pelatihan.id = m_standart_jabatan.pelatihan_id")
    ->where('jabatan_id', '=', $params['id'])
    ->findAll();
    foreach ($standart as $key => $value) {
        $pelatihann             = ['id' => $value->pelatihan_id, 'nama' => $value->nama_pelatihan];
        $value->pelatihan       = !empty($pelatihann) ? $pelatihann : [];
    }
    
    $rkerja = $db->select('*')
    ->from('m_rencana_kerja')
    ->where('jabatan_id', '=', $params['id'])
    ->findAll();

    return successResponse($response, ["pekerjaan" => $pekerjaan, "standart" => $standart, "rkerja" => $rkerja]);
});