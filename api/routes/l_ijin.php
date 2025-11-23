<?php

$app->get('/l_ijin/laporan', function ($request, $response) {
    $params = $request->getParams();
    $db     = $this->db;
    $db->select('karyawan.id as karyawan_id, karyawan.nama as nama_karyawan,karyawan.r_jabatan_id,r_jabatan.m_jabatan_id,m_jabatan.nama as nama_jabatan,r_jabatan.status_karyawan,m_so.nama as sub_bagian,r_jabatan.tgl_mulai,t_ijin.id as t_ijin_id,t_ijin.ijin as tipe_ijin,t_ijin.tgl_mulai as tgl_mulai_ijin, t_ijin.tgl_selesai as tgl_selesai_ijin,t_ijin.jam, t_ijin.keterangan as ket_ijin, t_ijin.status as status_ijin, m_cuti.nama as nama_cuti')
        ->from('karyawan')
        ->innerJoin('t_ijin', 't_ijin.karyawan_id = karyawan.id')
        ->innerJoin('r_jabatan', 'r_jabatan.id = karyawan.r_jabatan_id AND r_jabatan.status = "SK" ')
        ->leftJoin('m_jabatan', 'm_jabatan.id = r_jabatan.m_jabatan_id')
        ->leftJoin('m_so', 'm_so.id = r_jabatan.m_so_id')
        ->leftJoin('m_cuti', 'm_cuti.id = t_ijin.m_cuti_id')
        ->where('t_ijin.status', '=', 'approve');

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
         $db->customWhere("(t_ijin.tgl_mulai BETWEEN '".$params["startDate"]."'  AND '".$params["endDate"]."' ) OR  (t_ijin.tgl_selesai BETWEEN '".$params["startDate"]."' AND '".$params["endDate"]."' ) OR ('".$params["startDate"]."'  BETWEEN t_ijin.tgl_mulai  AND t_ijin.tgl_selesai ) OR ('".$params["endDate"]."'  BETWEEN t_ijin.tgl_mulai  AND t_ijin.tgl_selesai ) ", "AND");
        // $db->customWhere("MONTH(r_jabatan.tgl_mulai) = '".$params["bulan"]."' ","AND");
        // $db->customWhere("YEAR(r_jabatan.tgl_mulai) = '".$params["tahun"]."' ","AND");
    }
    if (isset($params['tipe_ijin']) && !empty($params['tipe_ijin'])) {
        $db->where("t_ijin.ijin","=",$params["tipe_ijin"]);
    }
    $db->orderBy("t_ijin.id ASC");
    $findijin = $db->findAll();

    $arr_data = [];
    foreach ($findijin as $key => $value) {
        if (!empty($value->jam)) {
            $value->jam = date("H:i",$value->jam);
        }else{
            $value->jam = null;
        }
        $value->tgl_mulai_ijin = date("d-m-Y", strtotime($value->tgl_mulai_ijin));
        $value->tgl_selesai_ijin = date("d-m-Y", strtotime($value->tgl_selesai_ijin));
        $arr_data[$value->karyawan_id]["nama"] = $value->nama_karyawan;
        $arr_data[$value->karyawan_id]["nama_jabatannya"] = $value->nama_jabatan;
        $arr_data[$value->karyawan_id]["nama_sub_bagiannya"] = $value->sub_bagian;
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
        $content = $view->fetch('laporan/l_ijin.html', [
            "data" => $arr_data,
            "nama_karyawan" => (isset($params["nama_karyawan"]) && $params["nama_karyawan"] != '') ? $params["nama_karyawan"] : "SEMUA KARYAWAN",
            "nama_sub_bagian" => (isset($params["nama_sub_bagian"]) && $params["nama_sub_bagian"] != '') ? $params["nama_sub_bagian"] : "SEMUA SUB BAGIAN",
            "periode" => ($params["allPeriode"] ==  'false') ? date("d-m-Y",strtotime($params["startDate"])).' s/d '.date("d-m-Y",strtotime($params["endDate"])) : "SEMUA PERIODE",
            "tipe_ijin" => (isset($params["tipe_ijin"]) && $params["tipe_ijin"] != '') ? $params["tipe_ijin"] : "SEMUA TIPE",
            "user" => $_SESSION["user"],
        ]);
        header("Content-type: application/vnd.ms-excel");
        header("Content-Disposition: attachment;Filename=laporan-izin.xls");
        echo $content;
    } elseif (isset($params['print']) && $params['print'] == 1) {
        $view    = twigView();
        $content = $view->fetch('laporan/l_ijin.html', [
            "data" => $arr_data,
            "nama_karyawan" => (isset($params["nama_karyawan"]) && $params["nama_karyawan"] != '') ? $params["nama_karyawan"] : "SEMUA KARYAWAN",
            "nama_sub_bagian" => (isset($params["nama_sub_bagian"]) && $params["nama_sub_bagian"] != '') ? $params["nama_sub_bagian"] : "SEMUA SUB BAGIAN",
            "periode" => ($params["allPeriode"] ==  'false') ? date("d-m-Y",strtotime($params["startDate"])).' s/d '.date("d-m-Y",strtotime($params["endDate"])) : "SEMUA PERIODE",
            "tipe_ijin" => (isset($params["tipe_ijin"]) && $params["tipe_ijin"] != '') ? $params["tipe_ijin"] : "SEMUA TIPE",
            "user" => $_SESSION["user"],
        ]);
        echo $content;
        echo '<script type="text/javascript">window.print();setTimeout(function () { window.close(); }, 500);</script>';
    } else {
        return successResponse($response, $arr_data);
    }
});
