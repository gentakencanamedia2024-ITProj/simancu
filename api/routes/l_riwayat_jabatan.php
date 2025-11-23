<?php

$app->get('/l_riwayat_jabatan/laporan', function ($request, $response) {
    $params = $request->getParams();
    $db     = $this->db;

    $db->select('karyawan.id as karyawan_id, karyawan.nama,karyawan.r_jabatan_id,r_jabatan.m_jabatan_id,m_jabatan.nama as nama_jabatan,r_jabatan.status_karyawan,m_so.nama as sub_bagian,r_jabatan.tgl_mulai')
        ->from('karyawan')
        ->innerJoin('r_jabatan', 'r_jabatan.karyawan_id = karyawan.id AND r_jabatan.status = "SK" ')
        ->leftJoin('m_jabatan', 'm_jabatan.id = r_jabatan.m_jabatan_id')
        ->leftJoin('m_so', 'm_so.id = r_jabatan.m_so_id');

    $db->customWhere('karyawan.status_karyawan != "KELUAR" || karyawan.status_karyawan IS NULL', 'AND');

    if (isset($params['karyawan_id']) && !empty($params['karyawan_id'])) {
        $db->where("karyawan.id","=",$params["karyawan_id"]);
    }
    if (isset($params['sub_bagian_id']) && !empty($params['sub_bagian_id'])) {
        $getAllSo = getAllSo();
        $get_Id = buildTreeV2($getAllSo,$params['sub_bagian_id']);
        $db->customWhere("r_jabatan.m_so_id IN (" . implode(",", $get_Id) . ")", "AND");
    }
    if (isset($params["allPeriode"]) && $params["allPeriode"] == 'false' ) {
        $db->customWhere("r_jabatan.tgl_mulai >= '".$params["startDate"]."' ","AND");
        $db->customWhere("r_jabatan.tgl_mulai <= '".$params["endDate"]."' ","AND");
        // $db->customWhere("MONTH(r_jabatan.tgl_mulai) = '".$params["bulan"]."' ","AND");
        // $db->customWhere("YEAR(r_jabatan.tgl_mulai) = '".$params["tahun"]."' ","AND");
    }

    $db->orderBy("r_jabatan.id ASC");
    $karyawan = $db->findAll();
    $arr_data = [];
    foreach ($karyawan as $key => $value) {
        $value->tgl_mulai = date("d-m-Y", strtotime($value->tgl_mulai));
        if ($params["berdasarkan"] == 'karyawan') {
            $arr_data[$value->karyawan_id]["nama"] = $value->nama;
            $arr_data[$value->karyawan_id]["detail"][] = $value;
        }else{
            $arr_data[$value->m_jabatan_id]["nama"] = $value->nama_jabatan;
            $arr_data[$value->m_jabatan_id]["detail"][] = $value;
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

    if (isset($params['export']) && $params['export'] == 1) {
        $view    = twigView();
        $content = $view->fetch('laporan/l_riwayat_jabatan.html', [
            "data" => $arr_data,
            "nama_karyawan" => (isset($params["nama_karyawan"]) && $params["nama_karyawan"] != '') ? $params["nama_karyawan"] : "SEMUA KARYAWAN",
            "nama_sub_bagian" => (isset($params["nama_sub_bagian"]) && $params["nama_sub_bagian"] != '') ? $params["nama_sub_bagian"] : "SEMUA SUB BAGIAN",
            "periode" => ($params["allPeriode"] ==  'false') ? date("d-m-Y",strtotime($params["startDate"])).' s/d '.date("d-m-Y",strtotime($params["endDate"])) : "SEMUA PERIODE",
            "user" => $_SESSION["user"],             
            "berdasarkan" => $params["berdasarkan"]
        ]);
        header("Content-type: application/vnd.ms-excel");
        header("Content-Disposition: attachment;Filename=laporan-riwayat-jabatan.xls");
        echo $content;
    } elseif (isset($params['print']) && $params['print'] == 1) {
        $view    = twigView();
        $content = $view->fetch('laporan/l_riwayat_jabatan.html', [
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
