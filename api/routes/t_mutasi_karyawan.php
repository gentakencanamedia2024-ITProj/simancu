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
        "karyawan_id"  => "required",
        "tgl_mulai"  => "required",
        "status_karyawan"  => "required",
    );
    GUMP::set_field_name("karyawan_id", "Karyawan");
    GUMP::set_field_name("tgl_mulai", "Tanggal");
    GUMP::set_field_name("m_so_id", "Struktur Organisasi");
    GUMP::set_field_name("m_jabatan_id", "Jabatan");
    GUMP::set_field_name("status_karyawan", "Status Karyawan");
    $cek = validate($data, $validasi, $custom);
    return $cek;
}
/**
 * Ambil semua r jabatan
 */
$app->get("/t_mutasi_karyawan/index", function ($request, $response) {
    $params = $request->getParams();
    $db     = $this->db;
    $db->select("r_jabatan.*, karyawan.nama as nama_karyawan, m_so.nama as nama_so, m_jabatan.nama as nama_jabatan")
    ->from("r_jabatan")
    ->join("left join", "karyawan", "karyawan.id = r_jabatan.karyawan_id")
    ->join("left join", "m_so", "m_so.id = r_jabatan.m_so_id")
    ->join("left join", "m_jabatan", "m_jabatan.id = r_jabatan.m_jabatan_id")
    ->orderBy("r_jabatan.id ASC");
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
        $value->karyawan_id = $db->find('select * from karyawan where id = '.$value->karyawan_id);
        $value->m_so_id = $db->find('select * from m_so where id = '.$value->m_so_id);
        $value->m_jabatan_id = $db->find('select * from m_jabatan where id = '.$value->m_jabatan_id);
    }
    return successResponse($response, ["list" => $models, "totalItems" => $totalItem]);
});
/**
 * Ambil Semua Jabatan
 */
$app->get("/t_mutasi_karyawan/listJabfilter", function ($request, $response) {
    $params = $request->getParams();
    $db = $this->db;
    $db->select("*")
        ->from("m_jabatan");
    $models = $db->findAll();
    return successResponse($response, $models);
});
/**
 * Save r jabatan
 */
$app->post("/t_mutasi_karyawan/save", function ($request, $response) {
    $data     = $request->getParams();
    // print_r($data);die();
    $db       = $this->db;
    $validasi = validasi($data["form"]);
    if ($validasi !== true) {
        return unprocessResponse($response, $validasi);
    }
    $cekdraftbefore = $db->select("*")
                        ->from("r_jabatan")
                        ->where("karyawan_id", "=", $data["form"]["karyawan_id"]["id"])
                        ->andWhere("status", "=", "Draft")
                        ->find();
    try {
        $data['karyawan_id'] = isset($data["form"]["karyawan_id"]["id"]) && !empty($data["form"]["karyawan_id"]["id"]) ? $data["form"]["karyawan_id"]["id"] : 0;

        $data['m_so_id'] = isset($data["form"]["m_so_id"]["id"]) && !empty($data["form"]["m_so_id"]["id"]) ? $data["form"]["m_so_id"]["id"] : 0;

        $data['m_jabatan_id'] = isset($data["form"]["m_jabatan_id"]["id"]) && !empty($data["form"]["m_jabatan_id"]["id"]) ? $data["form"]["m_jabatan_id"]["id"] : 0;

        $data['is_lebih'] = isset($data["form"]["m_jabatan_id"]["is_lebih"]) && !empty($data["form"]["m_jabatan_id"]["is_lebih"]) ? $data["form"]["m_jabatan_id"]["is_lebih"] : "";

        $data['tgl_mulai'] = isset($data["form"]["tgl_mulai"]) && !empty($data["form"]["tgl_mulai"]) ? date("Y-m-d",strtotime($data["form"]["tgl_mulai"])) : "";

        $data['tgl_efektif_kerja'] = isset($data["form"]["tgl_efektif_kerja"]) && !empty($data["form"]["tgl_efektif_kerja"]) ? date("Y-m-d",strtotime($data["form"]["tgl_efektif_kerja"])) : "";

        $data['no_sk'] = isset($data["form"]["no_sk"]) && !empty($data["form"]["no_sk"]) ? $data["form"]["no_sk"] : "";

        $data['status_karyawan'] = isset($data["form"]["status_karyawan"]) && !empty($data["form"]["status_karyawan"]) ? $data["form"]["status_karyawan"] : "";

        $data['keterangan'] = isset($data["form"]["keterangan"]) && !empty($data["form"]["keterangan"]) ? $data["form"]["keterangan"] : "";
        // print_r($data['is_lebih']);die();
        if (!empty($data['is_lebih']) && $data['is_lebih'] == 1)  {
            if (isset($data["form"]["id"])) {
                if ($data['status'] == 'Draft') {
                    $data['r_jabatan_sebelumnya'] = "0";
                    $model = $db->update("r_jabatan", $data, ["id" => $data["form"]["id"]]);
                }else if($data['status'] == 'SK') {
                    $data['r_jabatan_sebelumnya'] = isset($data["riwayat"]["id"]) ? $data["riwayat"]["id"] : "0";
                    $model = $db->update("r_jabatan", $data, ["id" => $data["form"]["id"]]);
                }            
            } else {
                if ($data['status'] == 'Draft') {
                    if (!empty($cekdraftbefore)) {
                        return unprocessResponse($response, ["Masih ada Draft sebelumnya pada karyawan ini"]);
                    }
                    $data['r_jabatan_sebelumnya'] = "0";
                    $model = $db->insert("r_jabatan", $data);
                }else if($data['status'] == 'SK') {
                    $data['r_jabatan_sebelumnya'] = isset($data["riwayat"]["id"]) ? $data["riwayat"]["id"] : "0";
                    $model = $db->insert("r_jabatan", $data);
                }
            }
            if ($model->status == 'SK') {
                $karyawan_id = $model->karyawan_id;
                $jabatanupdate['r_jabatan_id'] = $model->id;
                $jabatanupdate['status_karyawan'] = $model->status_karyawan;
                $models = $db->update("karyawan", $jabatanupdate, ["id" => $karyawan_id]);
            }
        }else if ($data['is_lebih'] == 0) {
            if ($data["form"]["status_karyawan"] != "KELUAR") {
                 $db->select("r_jabatan.*, karyawan.nama")
                    ->from("karyawan")
                    ->join("inner join", "r_jabatan", "karyawan.r_jabatan_id = r_jabatan.id")
                    ->where("m_jabatan_id", "=", $data["form"]["m_jabatan_id"]["id"])
                    ->andWhere("m_so_id", "=", $data['m_so_id']);

                    $cekkapasitastunggal = $db->find();
            }else{
                $cekkapasitastunggal = FALSE;
            }
           
            if (!$cekkapasitastunggal) {
                if (isset($data["form"]["id"])) {
                    if ($data['status'] == 'Draft') {
                        $data['r_jabatan_sebelumnya'] = "0";
                        $model = $db->update("r_jabatan", $data, ["id" => $data["form"]["id"]]);
                    }else if($data['status'] == 'SK') {
                        $data['r_jabatan_sebelumnya'] = isset($data["riwayat"]["id"]) ? $data["riwayat"]["id"] : "0";
                        $model = $db->update("r_jabatan", $data, ["id" => $data["form"]["id"]]);
                    }            
                } else {
                    if ($data['status'] == 'Draft') {
                        if (!empty($cekdraftbefore)) {
                            return unprocessResponse($response, ["Masih ada Draft sebelumnya pada karyawan ini"]);
                        }
                        $data['r_jabatan_sebelumnya'] = "0";
                        $model = $db->insert("r_jabatan", $data);
                    }else if($data['status'] == 'SK') {
                        $data['r_jabatan_sebelumnya'] = isset($data["riwayat"]["id"]) ? $data["riwayat"]["id"] : "0";
                        $model = $db->insert("r_jabatan", $data);
                    }
                }
                if ($model->status == 'SK') {
                    $karyawan_id = $model->karyawan_id;
                    $jabatanupdate['r_jabatan_id'] = $model->id;
                    $jabatanupdate['status_karyawan'] = $model->status_karyawan;
                    $models = $db->update("karyawan", $jabatanupdate, ["id" => $karyawan_id]);
                }
            }else {
               return unprocessResponse($response, ["Jabatan sudah diduduki Oleh " . $cekkapasitastunggal->nama]);
            }
        }else {
            return unprocessResponse($response, ["Kapasitas Jabatan Belum diSetting"]);
        }        
        return successResponse($response, $model);
    } catch (Exception $e) {
        return unprocessResponse($response, $e);
    }    
});
/**
 * Hapus r jabatan
 */
$app->post("/t_mutasi_karyawan/hapus", function ($request, $response) {
    $data     = $request->getParams();
    $db       = $this->db;
    try {
        $model = $db->delete("r_jabatan", ["id" => $data["id"]]);
        return successResponse($response, $model);
    } catch (Exception $e) {
        return unprocessResponse($response, ["terjadi masalah pada server"]);
    }
    return unprocessResponse($response, $validasi);
});

/**
 * Ambil Karyawan
 */
$app->get('/t_mutasi_karyawan/listKaryawan', function ($request, $response) {
  $db = $this->db;
  $params = $request->getParams();
  $cari = $params['val'];
  // print_r($cari);die();
  $db->select('*')
      ->from('karyawan')
      ->where("is_deleted", '=', 0)
      ->customWhere('status_karyawan != "KELUAR" || status_karyawan IS NULL', 'AND')
      ->customWhere('nama LIKE "%'.$cari.'%"', 'AND');
     $model =  $db->findAll();
    return successResponse($response, $model);
});
/**
 * Ambil Karyawan Jika Punya riwayat
 */
$app->get("/t_mutasi_karyawan/ceklistKaryawan", function ($request, $response) {
    $params = $request->getParams();
    $db = $this->db;
    $list_jabkaryawan = $db->find('select r_jabatan_id from karyawan where id = '.$params['id']);
    $db->select("r_jabatan.*, karyawan.nama as nama_karyawan")
        ->from("r_jabatan")
        ->join("left join", "karyawan", "r_jabatan.karyawan_id = karyawan.id")
        ->where("r_jabatan.id", '=', $list_jabkaryawan->r_jabatan_id)
        ->limit(1)
        ->orderBy('id DESC');
    $models = $db->findAll();
    foreach ($models as $key => $value) {
        $value->r_jabatan_id = $db->find('select * from m_jabatan where id = '.$value->m_jabatan_id);
    }
    try {
        if (!empty($models)) {
            $datanya = $models[0];
            return successResponse($response, $datanya);
        }else {
            return unprocessResponse($response, ["tidak ada riwayat"]);
        }
    } catch (Exception $e) {
        return unprocessResponse($response, ["terjadi kesalahan"]);
    }   
    
});
/**
 * Ambil Struktur Organisasi
 */
$app->get("/t_mutasi_karyawan/listSO", function ($request, $response) {
    $params = $request->getParams();
    $db = $this->db;
    $db->select("*")
        ->from("m_so")
        ->where("is_deleted", '=', 0);
    $models = $db->findAll();
    return successResponse($response, $models);
});
/**
 * Ambil Jabatan
 */
$app->get("/t_mutasi_karyawan/listJab", function ($request, $response) {
    $params = $request->getParams();
    $db = $this->db;
    $db->select("*")
        ->from("m_jabatan")
        ->where("is_deleted", '=', 0);
    $models = $db->findAll();
    return successResponse($response, $models);
});
/**
 * Ambil Standart Jabatan
 */
$app->get("/t_mutasi_karyawan/listStd", function ($request, $response) {
    $params = $request->getParams();
    $db = $this->db;
    $db->select("keterangan")
        ->from("m_standart_jabatan")
        ->where("jabatan_id", '=', $params['id']);
    $models = $db->findAll();
    return successResponse($response, $models);
});
$app->get("/t_mutasi_karyawan/KapasitasJab", function ($request, $response) {
    $params = $request->getParams();
    $db = $this->db;
    $db->select("is_lebih")
        ->from("m_jabatan")
        ->where("id", '=', $params['id']);
    $models = $db->find();
    return successResponse($response, $models);
});
$app->get('/t_mutasi_karyawan/print', function ($request, $response) {
    $params = $request->getParams();
    $db     = $this->db;
    $params['print'] = 1;
    $db->select('r_jabatan.id, r_jabatan.no_sk, r_jabatan.karyawan_id, r_jabatan.status_karyawan, r_jabatan.tgl_mulai, r_jabatan.created_at, karyawan.nik, karyawan.nama as nama_karyawan, karyawan.tempat_lahir_id, karyawan.tgl_lahir, karyawan.jenkel') //gurung tutuk
        ->from('r_jabatan')
        ->join("left join", "karyawan", "karyawan.id = r_jabatan.karyawan_id")
        ->where('r_jabatan.id', '=', $params['id_mutasi']);
    $model = $db->findAll();
    
    $pendidikan_terakhir = $db->select('r_pendidikan.detail_jenjang, r_pendidikan.asal_sekolah')
                           ->from('r_pendidikan')
                           ->where('r_pendidikan.karyawan_id', '=', $model[0]->karyawan_id)
                           ->limit(1)
                           ->OrderBy('r_pendidikan.id DESC')
                           ->find();
    
    $arr_data = [];
    foreach ($model as $key => $value) {
        $value->tgl_mulai = date("d F Y", strtotime($value->tgl_mulai));
        $value->tgl_lahir = date("d F Y", strtotime($value->tgl_lahir));
        $value->created_at = date("d F Y", $value->created_at);
        if (isset($value->status_karyawan) && $value->status_karyawan == 'KTT1') {
            $value->status_karyawan = 'KARYAWAN TIDAK TETAP KESATU';
        }else if (isset($value->status_karyawan)&& $value->status_karyawan  == 'KTT2') {
            $value->status_karyawan = 'KARYAWAN TIDAK TETAP KEDUA';
        }else if (isset($value->status_karyawan) && $value->status_karyawan == 'CKT') {
            $value->status_karyawan = 'CALON KARYAWAN TETAP';
        }else if (isset($value->status_karyawan) && $value->status_karyawan == 'KT') {
            $value->status_karyawan = 'KARYAWAN TETAP';
        }else if (isset($value->status_karyawan) && $value->status_karyawan == 'KELUAR') {
            $value->status_karyawan = 'KELUAR';
        }
        if (isset($value->jenkel) && $value->jenkel == 'Laki') {
            $value->jenkel = 'Laki - Laki';
        }else if (isset($value->jenkel) && $value->jenkel == 'Perempuan') {
            $value->jenkel = 'Perempuan';
        }
        $arr_data[$value->id]["no_sk"] = $value->no_sk;
        $arr_data[$value->id]["nama"] = $value->nama_karyawan;
        $arr_data[$value->id]["tempat_lahir"] = $value->tempat_lahir_id;
        $arr_data[$value->id]["tgl_lahir"] = $value->tgl_lahir;
        $arr_data[$value->id]["jenkel"] = $value->jenkel;
        $arr_data[$value->id]["pendidikan_terakhir"] = !empty($pendidikan_terakhir->detail_jenjang) ? $pendidikan_terakhir->detail_jenjang : null;
        $arr_data[$value->id]["status_karyawan"] = $value->status_karyawan;
        $arr_data[$value->id]["tgl_mulai"] = $value->tgl_mulai;
        $arr_data[$value->id]["nik"] = $value->nik;
        $arr_data[$value->id]["ditetapkan_pada"] = $value->created_at;        
    }       

    if (isset($params['print']) && $params['print'] == 1) {
        $view    = twigView();
        $content = $view->fetch('laporan/sk_statuskaryawan.html', [
            "data" => $arr_data,
            "user" => $_SESSION["user"],            
        ]);
        echo $content;
        echo '<script type="text/javascript">window.print();setTimeout(function () { window.close(); }, 500);</script>';
    } else {
        return successResponse($response, $arr_data);
    }
});