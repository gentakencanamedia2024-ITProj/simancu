<?php

$app->get('/l_rpelatihan/laporan', function ($request, $response) {
    $params = $request->getParams();
    $db     = $this->db;
    // print_r($params);die();

    $db->select('karyawan.id as karyawan_id, karyawan.nama,karyawan.r_jabatan_id,r_jabatan.m_jabatan_id,m_jabatan.nama as nama_jabatan,r_jabatan.status_karyawan,m_so.nama as sub_bagian,r_jabatan.tgl_mulai,r_diklat.nama as nama_pelatihan, r_diklat.tanggal_diklat, r_diklat.tanggal_selesai_diklat, r_diklat.m_pelatihan_id, m_pelatihan.nama as jenis_pelatihan')
        ->from('karyawan')
        ->innerJoin('r_diklat', 'r_diklat.karyawan_id = karyawan.id')
        ->innerJoin('r_jabatan', 'r_jabatan.id = karyawan.r_jabatan_id')
        ->leftJoin('m_jabatan', 'm_jabatan.id = r_jabatan.m_jabatan_id')
        ->leftJoin('m_so', 'm_so.id = r_jabatan.m_so_id')
        ->leftJoin('m_pelatihan', 'm_pelatihan.id = r_diklat.m_pelatihan_id');

    $db->customWhere('karyawan.status_karyawan != "KELUAR" || karyawan.status_karyawan IS NULL', 'AND');

    if (isset($params['karyawan_id']) && !empty($params['karyawan_id'])) {
        $db->where("karyawan.id","=",$params["karyawan_id"]);
    }
    if (isset($params['jenis_pelatihan_id']) && !empty($params['jenis_pelatihan_id'])) {
        $db->where("r_diklat.m_pelatihan_id","=",$params["jenis_pelatihan_id"]);
    }
    if (isset($params['sub_bagian_id']) && !empty($params['sub_bagian_id'])) {
        $getAllSo = getAllSo();
        $get_Id = buildTreeV2($getAllSo,$params['sub_bagian_id']);
        $db->customWhere("r_jabatan.m_so_id IN (" . implode(",", $get_Id) . ")", "AND");
    }
    if (isset($params["allPeriode"]) && $params["allPeriode"] == 'false' ) {
        $db->customWhere("(r_diklat.tanggal_diklat BETWEEN '".$params["startDate"]."'  AND '".$params["endDate"]."' ) OR  (r_diklat.tanggal_selesai_diklat BETWEEN '".$params["startDate"]."' AND '".$params["endDate"]."' ) OR ('".$params["startDate"]."'  BETWEEN r_diklat.tanggal_diklat  AND r_diklat.tanggal_selesai_diklat ) OR ('".$params["endDate"]."'  BETWEEN r_diklat.tanggal_diklat  AND r_diklat.tanggal_selesai_diklat ) ", "AND");
        /*$db->customWhere("r_diklat.tanggal_diklat >= '".$params["startDate"]."' ","AND");
        $db->customWhere("r_diklat.tanggal_selesai_diklat <= '".$params["endDate"]."' ","AND");*/
        // $db->customWhere("MONTH(r_jabatan.tgl_mulai) = '".$params["bulan"]."' ","AND");
        // $db->customWhere("YEAR(r_jabatan.tgl_mulai) = '".$params["tahun"]."' ","AND");
    }
    $db->orderBy("r_diklat.id ASC");
    $karyawan = $db->findAll();
    $arr_data = [];
    foreach ($karyawan as $key => $value) {
        $value->tanggal_diklat = date("d-m-Y", strtotime($value->tanggal_diklat));
        $value->tanggal_selesai_diklat = date("d-m-Y", strtotime($value->tanggal_selesai_diklat));
        if ($params["berdasarkan"] == 'karyawan') {
            $arr_data[$value->karyawan_id]["nama"] = $value->nama;
            $arr_data[$value->karyawan_id]["detail"][] = $value;
        }else{
            $arr_data[$value->m_pelatihan_id]["nama"] = $value->jenis_pelatihan;
            $arr_data[$value->m_pelatihan_id]["detail"][] = $value;
        }
    }

    foreach ($arr_data as $key => $value) {
        $arr_data[$key]["rowspan"] = count($value["detail"]);
        foreach ($value["detail"] as $k => $v) {
            if ($k == 0) {
                $arr_data[$key]["index"] = $v;
                unset($arr_data[$key]["detail"][$k]);
            }
        }
    }
    // print_r($arr_data);die();
    if (isset($params['export']) && $params['export'] == 1) {
        $view    = twigView();
        $content = $view->fetch('laporan/l_rpelatihan.html', [
            "data" => $arr_data,
            "nama_karyawan" => (isset($params["nama_karyawan"]) && $params["nama_karyawan"] != '') ? $params["nama_karyawan"] : "SEMUA KARYAWAN",
            "nama_sub_bagian" => (isset($params["nama_sub_bagian"]) && $params["nama_sub_bagian"] != '') ? $params["nama_sub_bagian"] : "SEMUA SUB BAGIAN",
            "periode" => ($params["allPeriode"] ==  'false') ? date("d-m-Y",strtotime($params["startDate"])).' s/d '.date("d-m-Y",strtotime($params["endDate"])) : "SEMUA PERIODE",
            "user" => $_SESSION["user"],             
            "berdasarkan" => $params["berdasarkan"]
        ]);
        header("Content-type: application/vnd.ms-excel");
        header("Content-Disposition: attachment;Filename=laporan-riwayat-pelatihan.xls");
        echo $content;
    } elseif (isset($params['print']) && $params['print'] == 1) {
        $view    = twigView();
        $content = $view->fetch('laporan/l_rpelatihan.html', [
            "data" => $arr_data,
            "nama_karyawan" => (isset($params["nama_karyawan"]) && $params["nama_karyawan"] != '') ? $params["nama_karyawan"] : "SEMUA KARYAWAN",
            "nama_sub_bagian" => (isset($params["nama_sub_bagian"]) && $params["nama_sub_bagian"] != '') ? $params["nama_sub_bagian"] : "SEMUA SUB BAGIAN",
            "periode" => ($params["allPeriode"] ==  'false') ? date("d-m-Y",strtotime($params["startDate"])).' s/d '.date("d-m-Y",strtotime($params["endDate"])) : "SEMUA PERIODE",
            "user" => $_SESSION["user"],            
            "berdasarkan" => $params["berdasarkan"]
        ]);
        echo $content;
        echo '<script type="text/javascript">window.print();setTimeout(function () { window.close(); }, 500);</script>';
    } else {
        return successResponse($response, $arr_data);
    }
});


/**
 * Ambil Jenis Pelatihan
 */
$app->get('/l_rpelatihan/getJenisPelatihan', function ($request, $response) {
  $db = $this->db;
  $params = $request->getParams();
  $cari = $params['val'];

  $db->select('*')
      ->from('m_pelatihan')
      ->where("is_deleted", '=', 0)
      ->customWhere('nama LIKE "%'.$cari.'%"', 'AND');
     $model =  $db->findAll();
    return successResponse($response, $model);
});