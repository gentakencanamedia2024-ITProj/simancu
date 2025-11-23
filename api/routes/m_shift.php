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
    GUMP::set_field_name("kode", "Kode");
    GUMP::set_field_name("nama", "Nama");
    $cek = validate($data, $validasi, $custom);
    return $cek;
}
function validasi2($data, $custom = array())
{
   $validasi = array(
        'nama'       => 'required',
    );
    // GUMP::set_field_name("nama", "Nama Detail");
    foreach ($data as $val) {
    $cek[]= validate($val, $validasi, $custom);
    }
    return $cek;
}
/**
 * Ambil semua m shift
 */
$app->get("/m_shift/index", function ($request, $response) {
    $params = $request->getParams();
    $db     = $this->db;
            $db->select("m_shift.*, m_departemen.nama as nama_departemen, m_so.nama as nama_so, m_unker.nama as nama_unker")
            ->from("m_shift")
            ->join("left join", "m_so", "m_so.id = m_shift.m_so_id")
            ->join("left join", "m_departemen", "m_departemen.id = m_shift.m_departemen_id")
            ->join("left join", "m_unker", "m_unker.id = m_shift.m_unker_id");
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
    foreach ($models as $key => $value) {
        if ($value->m_unker_id != 0) {
            $value->m_unker_id = $db->find('select * from m_unker where id = '.$value->m_unker_id);
        }
        if ($value->m_so_id != 0) {
           $value->m_so_id = $db->find('select * from m_so where id = '.$value->m_so_id);
        }
        if ($value->m_departemen_id != 0) {
           $value->m_departemen_id = $db->find('select * from m_departemen where id = '.$value->m_departemen_id);
        }
    }
    return successResponse($response, ["list" => $models, "totalItems" => $totalItem]);
});
/**
 * Save m shift
 */
$app->post("/m_shift/save", function ($request, $response) {
    $data     = $request->getParams();
    // print_r($data);die();
    $db       = $this->db;
    $validasi = validasi($data['form']);
    $validasi2 = validasi2($data['detNilai']);
    foreach ($validasi2 as $valid) {
      if ($valid !== true) {
        return unprocessResponse($response, $valid);
      }
    }
    if ($validasi !== true) {
        return unprocessResponse($response, $validasi);
    }
    try {
        if (isset($data["form"]["id"])) {
            $nilai = 0;
            foreach ($data['detNilai'] as $vals) {
                $jam_masuk=date('H:i', strtotime($vals['jam_masuk']));
                $jam_keluar=date('H:i', strtotime($vals['jam_pulang']));
                if ($jam_masuk==$jam_keluar) {
                    $nilai += 0;
                    return unprocessResponse($response, ['Jam masuk dan pulang tidak boleh sama']);
                }else {
                    $nilai += 1;
                }
            }
            if ($nilai > 0) {
                $data['form']['m_unker_id'] = (!empty($data['form']['m_unker_id'])) ? $data['form']['m_unker_id']['id'] : 0;
                $data['form']['m_so_id'] = (!empty($data['form']['m_so_id'])) ? $data['form']['m_so_id']['id'] : 0;
                $data['form']['m_departemen_id'] = (!empty($data['form']['m_departemen_id'])) ? $data['form']['m_departemen_id']['id'] : 0;
                $model = $db->update('m_shift', $data['form'],array('id' => $data['form']['id']));
                foreach ($data['detNilai'] as $vals) {
                    $jam_masuk=date('H:i', strtotime($vals['jam_masuk']));
                    $jam_keluar=date('H:i', strtotime($vals['jam_pulang']));
                    $vals['m_shift_id'] = $model->id;
                    $vals['jam_masuk'] = $jam_masuk;
                    $vals['jam_pulang'] = $jam_keluar;
                    
                    if(isset($vals['id'])){
                        $models = $db->update('m_shift_detail', $vals,array('id' => $vals['id']));
                    }else {
                        $models = $db->insert('m_shift_detail', $vals);
                    }
                }
            }
            return successResponse($response, $model);
        } else {
            $nilai = 0;
            foreach ($data['detNilai'] as $vals) {
                $jam_masuk=date('H:i', strtotime($vals['jam_masuk']));
                $jam_keluar=date('H:i', strtotime($vals['jam_pulang']));
                if ($jam_masuk==$jam_keluar) {
                    $nilai += 0;
                    return unprocessResponse($response, ['Jam masuk dan pulang tidak boleh sama']);
                }else {
                    $nilai += 1;
                }
            }
            if ($nilai > 0) {
                $data['form']['m_unker_id'] = (!empty($data['form']['m_unker_id'])) ? $data['form']['m_unker_id']['id'] : 0;
                $data['form']['m_so_id'] = (!empty($data['form']['m_so_id'])) ? $data['form']['m_so_id']['id'] : 0;
                $data['form']['m_departemen_id'] = (!empty($data['form']['m_departemen_id'])) ? $data['form']['m_departemen_id']['id'] : 0;
                
                $model = $db->insert('m_shift', $data['form']);
                foreach ($data['detNilai'] as $vals) {
                    $jam_masuk=date('H:i', strtotime($vals['jam_masuk']));
                    $jam_keluar=date('H:i', strtotime($vals['jam_pulang']));
                    $vals['m_shift_id'] = $model->id;
                    $vals['jam_masuk'] = $jam_masuk;
                    $vals['jam_pulang'] = $jam_keluar;
                    $models = $db->insert('m_shift_detail', $vals);
                }
            }
        }
        return successResponse($response, $model);
    } catch (Exception $e) {
        return unprocessResponse($response, $e);
    }
});
/**
 * Save status m shift
 */
$app->post("/m_shift/saveStatus", function ($request, $response) {
    $data     = $request->getParams();
    $db       = $this->db;
    $validasi = validasi($data);
    if ($validasi !== true) {
        return unprocessResponse($response, $validasi);
    }
    try {
        $model = $db->update("m_shift", $data, ["id" => $data["id"]]);
        return successResponse($response, $model);
    } catch (Exception $e) {
        return unprocessResponse($response, ["terjadi masalah pada server"]);
    }
});

/**
 * Hapus Shift
 */
$app->post("/m_shift/delete", function ($request, $response) {
    $data = $request->getParams();
    $db = $this->db;
    try {
        $delete = $db->delete('m_shift_detail', ["m_shift_id" => $data["id"]]);
        $model = $db->delete("m_shift", ["id" => $data["id"]]);
        return successResponse($response, $model);
    } catch (Exception $e) {
        return unprocessResponse($response, ["terjadi masalah pada server"]);
    }
    return unprocessResponse($response, $validasi);
});
/**
 * Hapus Shift Detail
 */
$app->delete('/m_shift/deleteDetail/{id}', function ($request, $response) {
    $db = $this->db;
    try {
        $delete = $db->delete('m_shift_detail', array('id' => $request->getAttribute('id')));
        return successResponse($response, ['data berhasil dihapus']);
    } catch (Exception $e) {
        return unprocessResponse($response, ['data tidak bisa dihapus, data ini sedang digunakan master lain']);
    }
});
/**
 * Generate Kode Shift
 */
$app->get("/m_shift/generate_kode", function($request, $response){
  $db = $this->db;
  $model  = $db->find("SELECT MAX(kode) as kode FROM m_shift");
  $kode   = generate_kode("SFT", $model->kode, 4);
  return json_encode(['kode' => $kode]);
});

$app->post('/m_shift/detNilai', function ($request, $response) {
    $db = $this->db;
    $params = $request->getParams();
    $model = $db->select('*')
    ->from('m_shift_detail')
    ->where('m_shift_id', '=', $params['id'])
    ->findAll();
    foreach ($model as $key => $value) {
      $value->jam_masuk = date('Y-m-d ') . $value->jam_masuk;
      $value->jam_pulang = date('Y-m-d ') . $value->jam_pulang;
    }
    return successResponse($response, $model);
});

/**
 * Ambil Struktur Organisasi
 */
$app->get("/m_shift/listSO", function ($request, $response) {
    $params = $request->getParams();
    $db = $this->db;
    $db->select("*")
        ->from("m_so");
    $models = $db->findAll();
    return successResponse($response, $models);
});

/**
 * Ambil Departemen berdasarkan SO
 */
$app->get("/m_shift/listDep", function ($request, $response) {
    $params = $request->getParams();
    $db = $this->db;
    $db->select("*")
        ->from("m_departemen")
        ->where("m_so_id", '=', $params['id']);
    $models = $db->findAll();
    return successResponse($response, $models);
});

/**
 * Ambil Unker berdasarkan Dep
 */
$app->get("/m_shift/listUnk", function ($request, $response) {
    $params = $request->getParams();
    $db = $this->db;
    $db->select("*")
        ->from("m_unker")
        ->where("m_departemen_id", '=', $params['id']);
    $models = $db->findAll();
    return successResponse($response, $models);
});