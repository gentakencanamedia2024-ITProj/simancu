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
        "periode"  => "required",
    );
    GUMP::set_field_name("karyawan_id", "Karyawan");
    GUMP::set_field_name("periode", "Periode");
    $cek = validate($data, $validasi, $custom);
    return $cek;
}
/**
 * Ambil semua m jabatan
 */
$app->get("/t_performa_kerja/index", function ($request, $response) {
    $params = $request->getParams();
    $db     = $this->db;
    $db->select("t_renca_kerja.*, karyawan.nama as nama_karyawan, m_jabatan.nama as nama_jabatan")
    ->from("t_renca_kerja")
    ->join("left join", "karyawan", "karyawan.id = t_renca_kerja.karyawan_id")
    ->join("LEFT JOIN", "r_jabatan", "karyawan.r_jabatan_id = r_jabatan.id")
    ->join("left join", "m_jabatan", "m_jabatan.id = t_renca_kerja.jabatan_id");

    $db->customWhere('karyawan.status_karyawan != "KELUAR" || karyawan.status_karyawan IS NULL', 'AND');

    if (isset($_SESSION["user"]["so_id"]) && !empty($_SESSION["user"]["so_id"])) {
        $getAllSo = getAllSo();
        $get_Id = buildTreeV2($getAllSo,$_SESSION["user"]["so_id"]);
        $db->customWhere("r_jabatan.m_so_id IN (" . implode(",", $get_Id) . ")", "AND");
    }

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
        $value->jabatan_id = $db->find('select * from m_jabatan where id = '.$value->jabatan_id);
    }

    
    return successResponse($response, ["list" => $models, "totalItems" => $totalItem]);
});
/**
 * Save m jabatan
 */
$app->post("/t_performa_kerja/save", function ($request, $response) {
    $data     = $request->getParams();

    $db       = $this->db;
    $validasi = validasi($data['form']);
    if ($validasi !== true) {
        return unprocessResponse($response, $validasi);
    }  
    try {
        // FORMAT DAN MEMASUKKAN DAFTAR HARI KE ARRAY
        $startDate  = strtotime($data['form']['periode']['startDate']);
        $endDate    = strtotime($data['form']['periode']['endDate']);

        $data['form']['tgl_periode_awal'] = date('Y-m-d', $startDate);;
        $data['form']['tgl_periode_akhir'] = date('Y-m-d', $endDate);;
        $data['form']['karyawan_id']   = $data['form']['karyawan_id']['id'];
        $data['form']['jabatan_id']    = $data['form']['jabatan_id']['id'];
        $data['form']['total_semua']    = $data['form']['total_semua'];
        $data['form']['catatan']    = $data['form']['catatan'];
        if (isset($data["form"]["id"])) {
            $model = $db->update("t_renca_kerja", $data['form'], ["id" => $data["form"]["id"]]);
        }else{
            $model = $db->insert("t_renca_kerja", $data['form']);
        }

        if (!empty($data['detRkerja'])) {
            foreach ($data['detRkerja'] as $detRkerja) {
                $detRkerja['rencana_kerja_id'] = $model->id;
                if (!empty($detRkerja["keterangan"])) {
                    if(isset($detRkerja['id'])){
                        $models = $db->update('t_rencana_kerja_det', $detRkerja,array('id' => $detRkerja['id']));
                    }else {

                        $models = $db->insert('t_rencana_kerja_det', $detRkerja);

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
 * Hapus
 */
$app->post("/t_performa_kerja/delete", function ($request, $response) {
    $data = $request->getParams();
    $db = $this->db;
    try {

        $deletedrk = $db->delete('t_rencana_kerja_det', ["rencana_kerja_id" => $data["id"]]);
        $model = $db->delete("t_renca_kerja", ["id" => $data["id"]]);
        return successResponse($response, $model);
    } catch (Exception $e) {
        return unprocessResponse($response, ["terjadi masalah pada server"]);
    }
    return unprocessResponse($response, $validasi);
});

$app->delete('/t_performa_kerja/deleteDetailrk/{id}', function ($request, $response) {
    $db = $this->db;
    try {        
        $delete = $db->delete('t_rencana_kerja_det', array('id' => $request->getAttribute('id')));
        return successResponse($response, ['data berhasil dihapus']);
    } catch (Exception $e) {
        return unprocessResponse($response, ['data tidak bisa dihapus, data ini sedang digunakan master lain']);
    }
});

/**
 * Ambil Karyawan
 */
$app->get('/t_performa_kerja/listKaryawan', function ($request, $response) {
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
$app->get("/t_performa_kerja/ceklistKaryawan", function ($request, $response) {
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
 * Ambil Refrensi Detail Rencana Kerja dari jabatan
 */
$app->post('/t_performa_kerja/detailJab', function ($request, $response) {
    $db = $this->db;
    $params = $request->getParams();
    $rkerja = $db->select('m_rencana_kerja.keterangan, m_jabatan.id as id_jabatan, karyawan.r_jabatan_id, r_jabatan.m_jabatan_id')
                    ->from('karyawan')
                    ->join("left join", "r_jabatan", "r_jabatan.id = karyawan.r_jabatan_id")
                    ->join("left join", "m_jabatan", "m_jabatan.id = r_jabatan.m_jabatan_id")
                    ->join("left join", "m_rencana_kerja", "m_rencana_kerja.jabatan_id = m_jabatan.id")
                    ->where("karyawan.r_jabatan_id", "=", $params['r_jabatan_id'])
                    ->findAll();
    return successResponse($response, ["rkerja" => $rkerja]);
});
/**
 * Ambil Detail Rencana Kerja
 */
$app->post('/t_performa_kerja/detailRencana', function ($request, $response) {
    $db = $this->db;
    $params = $request->getParams();

    $rkerja = $db->select('*')
    ->from('t_rencana_kerja_det')
    ->where('rencana_kerja_id', '=', $params['id'])
    ->findAll();
   
    return successResponse($response, ["rkerja" => $rkerja]);
});

/**
 * Ambil Jabatan
 */
$app->get("/t_performa_kerja/getJabatan", function ($request, $response) {
    $params = $request->getParams();
    $db = $this->db;
    $db ->select("*")
    ->from("m_jabatan")
    ->where("m_jabatan.is_deleted", "=", 0);
    $models = $db->findAll();
    return successResponse($response, $models);
});

$app->get('/t_performa_kerja/print', function ($request, $response) {
    $params = $request->getParams();
    $db     = $this->db;
    $params['print'] = 1;
    $db->select('t_renca_kerja.*, m_jabatan.nama as nama_jabatan, m_so.nama as nama_bagian, t_rencana_kerja_det.keterangan,t_rencana_kerja_det.keterangan_det,t_rencana_kerja_det.bobot, t_rencana_kerja_det.nilai,t_rencana_kerja_det.total,karyawan.nama as nama_karyawan')
        ->from('t_renca_kerja')
        ->join("left join", "karyawan", "karyawan.id = t_renca_kerja.karyawan_id")
        ->join("left join", "m_jabatan", "m_jabatan.id = t_renca_kerja.jabatan_id")
        ->join("left join", "m_so", "m_so.id = t_renca_kerja.m_so_id")
        ->join("left join", "t_rencana_kerja_det", "t_rencana_kerja_det.rencana_kerja_id = t_renca_kerja.id")
        ->where('t_renca_kerja.id', '=', $params['id_rencana_kerja']);
    $model = $db->findAll();

    $arr_data = [];
    foreach ($model as $key => $value) {
        $value->tgl_periode_awal = date("d-m-Y", strtotime($value->tgl_periode_awal));
        $value->tgl_periode_akhir = date("d-m-Y", strtotime($value->tgl_periode_akhir));
        $arr_data[$value->id]["nama"] = $value->nama_karyawan;
        $arr_data[$value->id]["jabatan"] = $value->nama_jabatan;
        $arr_data[$value->id]["subbagian"] = $value->nama_bagian;
        $arr_data[$value->id]["periode_awal"] = $value->tgl_periode_awal;
        $arr_data[$value->id]["periode_akhir"] = $value->tgl_periode_akhir;
        $arr_data[$value->id]["grandtotal"] = $value->total_semua;
        $arr_data[$value->id]["catatan"] = $value->catatan;
        $arr_data[$value->id]["created_by"] = $value->created_by;
        $arr_data[$value->id]["detail"][] = $value;
    }
    $dinilaioleh = $db->select('karyawan.nama as dinilai_oleh')
                    ->from('karyawan')
                    ->where('karyawan.id', '=', $arr_data[$value->id]["created_by"])
                    ->find();
                    
    if (isset($params['print']) && $params['print'] == 1) {
        $view    = twigView();
        $content = $view->fetch('laporan/l_performa_kerja.html', [
            "data" => $arr_data,
            "nama_karyawan" => $arr_data[$value->id]["nama"],
            "nama_jabatan" => $arr_data[$value->id]["jabatan"],
            "nama_bagian" => $arr_data[$value->id]["subbagian"],
            "periode" => $arr_data[$value->id]["periode_awal"].' s/d '.$arr_data[$value->id]["periode_akhir"],
            "periode_awal" => $arr_data[$value->id]["periode_awal"],
            "periode_akhir" => $arr_data[$value->id]["periode_akhir"],
            "dinilai_oleh" => $dinilaioleh->dinilai_oleh,
            "user" => $_SESSION["user"],            
        ]);
        echo $content;
        echo '<script type="text/javascript">window.print();setTimeout(function () { window.close(); }, 500);</script>';
    } else {
        return successResponse($response, $arr_data);
    }
});