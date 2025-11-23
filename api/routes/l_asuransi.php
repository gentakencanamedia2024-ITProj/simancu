<?php

$app->get('/l_asuransi/laporan', function ($request, $response) {
    $params = $request->getParams();
    $db     = $this->db;
    
    $db->select('karyawan.id as karyawan_id, karyawan.nama as nama_karyawan,karyawan.r_jabatan_id,r_jabatan.m_jabatan_id,m_jabatan.nama as nama_jabatan,r_jabatan.status_karyawan,m_so.nama as sub_bagian,r_jabatan.tgl_mulai, t_asuransi.id as t_asuransi_id,t_asuransi.nama as nama_vendor, t_asuransi.nama_produk, t_asuransi.no_polis, t_asuransi.tgl_aktif_polis, t_asuransi.tgl_jatuh_tempo_polis, t_asuransi.premi_tahunan,t_asuransi.nama_agen')
        ->from('karyawan')
        ->innerJoin('t_asuransi', 't_asuransi.karyawan_id = karyawan.id')
        ->innerJoin('r_jabatan', 'r_jabatan.id = karyawan.r_jabatan_id AND r_jabatan.status = "SK" ')
        ->leftJoin('m_jabatan', 'm_jabatan.id = r_jabatan.m_jabatan_id')
        ->leftJoin('m_so', 'm_so.id = r_jabatan.m_so_id');
        

    $db->customWhere('karyawan.status_karyawan != "KELUAR" || karyawan.status_karyawan IS NULL', 'AND');

    if (isset($params['karyawan_id']) && !empty($params['karyawan_id'])) {
        $db->where("karyawan.id","=",$params["karyawan_id"]);
    }
    if (isset($params['nama_vendor']) && !empty($params['nama_vendor'])) {
        $db->where("t_asuransi.nama","LIKE",$params["nama_vendor"]);
    }
    if (isset($params['nama_agen']) && !empty($params['nama_agen'])) {
        $db->where("t_asuransi.nama_agen","LIKE",$params["nama_agen"]);
    }
    if (isset($params['sub_bagian_id']) && !empty($params['sub_bagian_id'])) {
        $getAllSo = getAllSo();
        $get_Id = buildTreeV2($getAllSo,$params['sub_bagian_id']);
        $db->customWhere("r_jabatan.m_so_id IN (" . implode(",", $get_Id) . ")", "AND");
    }
    if (isset($params["allPeriode"]) && $params["allPeriode"] == 'false' ) {
        $db->customWhere("t_asuransi.tgl_jatuh_tempo_polis >= '".$params["startDate"]."' ","AND");
        $db->customWhere("t_asuransi.tgl_jatuh_tempo_polis <= '".$params["endDate"]."' ","AND");
    }
    // if (isset($params["allPeriode"]) && $params["allPeriode"] == 'false') {
    //     $db->customWhere("MONTH(t_asuransi.tgl_jatuh_tempo_polis) = '".$params["bulan"]."' ","AND");
    //     $db->customWhere("YEAR(t_asuransi.tgl_jatuh_tempo_polis) = '".$params["tahun"]."' ","AND");
    // }

    $db->orderBy("t_asuransi.id ASC");
    $asuransi = $db->findAll();

    $arr_data = [];
    foreach ($asuransi as $key => $value) {
        $arr_data[$value->karyawan_id]["nama"] = $value->nama_karyawan;
        $arr_data[$value->karyawan_id]["nama_jabatannya"] = $value->nama_jabatan;
        $arr_data[$value->karyawan_id]["nama_sub_bagiannya"] = $value->sub_bagian;
        $value->tgl_aktif_polis = date("d-m-Y", strtotime($value->tgl_aktif_polis));
        $value->tgl_jatuh_tempo_polis = date("d-m-Y", strtotime($value->tgl_jatuh_tempo_polis));
        $arr_data[$value->karyawan_id]["detail"][] = $value;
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
        $content = $view->fetch('laporan/l_asuransi.html', [
            "data" => $arr_data,
            "nama_karyawan" => (isset($params["nama_karyawan"]) && $params["nama_karyawan"] != '') ? $params["nama_karyawan"] : "SEMUA KARYAWAN",
            "nama_sub_bagian" => (isset($params["nama_sub_bagian"]) && $params["nama_sub_bagian"] != '') ? $params["nama_sub_bagian"] : "SEMUA SUB BAGIAN",
            // "periode" => ($params["allPeriode"] ==  'false') ? getBulanIndo($params["bulan"])." ".$params["tahun"] : "SEMUA PERIODE",
            "periode" => ($params["allPeriode"] ==  'false') ? date("d-m-Y",strtotime($params["startDate"])).' s/d '.date("d-m-Y",strtotime($params["endDate"])) : "SEMUA PERIODE",
            "user" => $_SESSION["user"],
        ]);
        header("Content-type: application/vnd.ms-excel");
        header("Content-Disposition: attachment;Filename=laporan-asuransi.xls");
        echo $content;
    } elseif (isset($params['print']) && $params['print'] == 1) {
        $view    = twigView();
        $content = $view->fetch('laporan/l_asuransi.html', [
            "data" => $arr_data,
            "nama_karyawan" => (isset($params["nama_karyawan"]) && $params["nama_karyawan"] != '') ? $params["nama_karyawan"] : "SEMUA KARYAWAN",
            "nama_sub_bagian" => (isset($params["nama_sub_bagian"]) && $params["nama_sub_bagian"] != '') ? $params["nama_sub_bagian"] : "SEMUA SUB BAGIAN",
            // "periode" => ($params["allPeriode"] ==  'false') ? getBulanIndo($params["bulan"])." ".$params["tahun"] : "SEMUA PERIODE",
            "periode" => ($params["allPeriode"] ==  'false') ? date("d-m-Y",strtotime($params["startDate"])).' s/d '.date("d-m-Y",strtotime($params["endDate"])) : "SEMUA PERIODE",
            "user" => $_SESSION["user"],
        ]);
        echo $content;
        echo '<script type="text/javascript">window.print();setTimeout(function () { window.close(); }, 500);</script>';
    } else {
        return successResponse($response, $arr_data);
    }
});
