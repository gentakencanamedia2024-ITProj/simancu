<?php

$app->get('/l_ckinerja/laporan', function ($request, $response) {
    $params = $request->getParams();
    $db     = $this->db;
    // print_r($params);die();
    $db->select('karyawan.id as karyawan_id, karyawan.nama as nama_karyawan,karyawan.r_jabatan_id,r_jabatan.m_jabatan_id,m_jabatan.nama as nama_jabatan,r_jabatan.status_karyawan,m_so.nama as sub_bagian,r_jabatan.tgl_mulai,t_renca_kerja.jabatan_id,t_renca_kerja.tgl_periode_awal,t_renca_kerja.tgl_periode_akhir,t_renca_kerja.created_by as dinilai_oleh,t_rencana_kerja_det.rencana_kerja_id,t_rencana_kerja_det.keterangan, t_rencana_kerja_det.bobot, t_rencana_kerja_det.nilai, t_rencana_kerja_det.total, t_renca_kerja.total_semua')
        ->from('karyawan')
        ->innerJoin('t_renca_kerja', 't_renca_kerja.karyawan_id = karyawan.id')
        ->innerJoin('r_jabatan', 'r_jabatan.id = karyawan.r_jabatan_id AND r_jabatan.status = "SK" ')
        ->leftJoin('m_jabatan', 'm_jabatan.id = r_jabatan.m_jabatan_id')
        ->leftJoin('m_so', 'm_so.id = r_jabatan.m_so_id')
        ->leftJoin('t_rencana_kerja_det', 't_rencana_kerja_det.rencana_kerja_id = t_renca_kerja.id');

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
        $db->customWhere("(t_renca_kerja.tgl_periode_awal BETWEEN '".$params["startDate"]."'  AND '".$params["endDate"]."' ) OR  (t_renca_kerja.tgl_periode_akhir BETWEEN '".$params["startDate"]."' AND '".$params["endDate"]."' ) OR ('".$params["startDate"]."'  BETWEEN t_renca_kerja.tgl_periode_awal  AND t_renca_kerja.tgl_periode_akhir ) OR ('".$params["endDate"]."'  BETWEEN t_renca_kerja.tgl_periode_awal  AND t_renca_kerja.tgl_periode_akhir ) ", "AND");
        /*$db->customWhere("t_renca_kerja.tgl_periode_awal >= '".$params["startDate"]."' ","AND");
        $db->customWhere("t_renca_kerja.tgl_periode_akhir <= '".$params["endDate"]."' ","AND");*/
    }

    $db->where("t_renca_kerja.total_semua", ">=",$params["nilai_dari"]);
    $db->andWhere("t_renca_kerja.total_semua", "<=",$params["nilai_sampai"]);
    $db->orderBy("t_renca_kerja.id ASC");
    $rencanakerja = $db->findAll();

    $arr_data = [];
    foreach ($rencanakerja as $key => $value) {
        $arr_data[$value->rencana_kerja_id]["nama"] = $value->nama_karyawan;
        $arr_data[$value->rencana_kerja_id]["nama_jabatannya"] = $value->nama_jabatan;
        $arr_data[$value->rencana_kerja_id]["nama_sub_bagiannya"] = $value->sub_bagian;
        $arr_data[$value->rencana_kerja_id]["periodeawal"] = date("d-m-Y", strtotime($value->tgl_periode_awal));
        $arr_data[$value->rencana_kerja_id]["periodeakhir"] = date("d-m-Y", strtotime($value->tgl_periode_akhir));
        $arr_data[$value->rencana_kerja_id]["total_semua"] = $value->total_semua;
        $arr_data[$value->rencana_kerja_id]["nama_penilai"] = $data = $db->find("select nama from karyawan where id = '" . $value->dinilai_oleh . "'"); 
        $arr_data[$value->rencana_kerja_id]["detail_rencana_kerja"][] = $value;
    }

    foreach ($arr_data as $key => $value) {
        $arr_data[$key]["rowspan"] = count($value["detail_rencana_kerja"]);
        foreach ($value["detail_rencana_kerja"] as $k => $v) {
            if ($k == 0) {
                $arr_data[$key]["index"] = $v;
                unset($arr_data[$key]["detail_rencana_kerja"][$k]);
            }
        }
    }
    if (isset($params['export']) && $params['export'] == 1) {
        $view    = twigView();
        $content = $view->fetch('laporan/l_ckinerja.html', [
            "data" => $arr_data,
            "nama_karyawan" => (isset($params["nama_karyawan"]) && $params["nama_karyawan"] != '') ? $params["nama_karyawan"] : "SEMUA KARYAWAN",
            "nama_sub_bagian" => (isset($params["nama_sub_bagian"]) && $params["nama_sub_bagian"] != '') ? $params["nama_sub_bagian"] : "SEMUA SUB BAGIAN",
            "periode" => ($params["allPeriode"] ==  'false') ? date("d-m-Y",strtotime($params["startDate"])).' s/d '.date("d-m-Y",strtotime($params["endDate"])) : "SEMUA PERIODE",
            "user" => $_SESSION["user"],             
        ]);
        header("Content-type: application/vnd.ms-excel");
        header("Content-Disposition: attachment;Filename=laporan-penilaian.xls");
        echo $content;
    } elseif (isset($params['print']) && $params['print'] == 1) {
        $view    = twigView();
        $content = $view->fetch('laporan/l_ckinerja.html', [
            "data" => $arr_data,
            "nama_karyawan" => (isset($params["nama_karyawan"]) && $params["nama_karyawan"] != '') ? $params["nama_karyawan"] : "SEMUA KARYAWAN",
            "nama_sub_bagian" => (isset($params["nama_sub_bagian"]) && $params["nama_sub_bagian"] != '') ? $params["nama_sub_bagian"] : "SEMUA SUB BAGIAN",
            "periode" => ($params["allPeriode"] ==  'false') ? date("d-m-Y",strtotime($params["startDate"])).' s/d '.date("d-m-Y",strtotime($params["endDate"])) : "SEMUA PERIODE",
            "user" => $_SESSION["user"],       
        ]);
        echo $content;
        echo '<script type="text/javascript">window.print();setTimeout(function () { window.close(); }, 500);</script>';
    } else {
        return successResponse($response, $arr_data);
    }
});
