<?php
// PELATIHAN YANG BELUM DIIKUTI
$app->get('/l_pelatihan/laporan', function ($request, $response) {
    $params = $request->getParams();
    $db     = $this->db;
    // print_r($params);die();

    $db->select('karyawan.id as karyawan_id, karyawan.nama,karyawan.r_jabatan_id,r_jabatan.m_jabatan_id,r_jabatan.status_karyawan,m_standart_jabatan.jabatan_id, m_standart_jabatan.pelatihan_id,m_pelatihan.nama as jenis_pelatihan,m_jabatan.nama as nama_jabatan,r_diklat.id as id_diklat')
    ->from('karyawan')
    ->join("left join", "r_jabatan", "r_jabatan.id = karyawan.r_jabatan_id")
    ->join("left join", "m_jabatan", "m_jabatan.id = r_jabatan.m_jabatan_id")
    ->join("inner join", "m_standart_jabatan", "m_standart_jabatan.jabatan_id = r_jabatan.m_jabatan_id AND pelatihan_id IS NOT NULL")
    ->join("left join", "m_pelatihan", "m_pelatihan.id = m_standart_jabatan.pelatihan_id")
    ->join("left join", "r_diklat", "r_diklat.karyawan_id = karyawan.id AND r_diklat.m_pelatihan_id = m_standart_jabatan.pelatihan_id")
    ->orderBy('karyawan.id DESC');

    $db->customWhere('karyawan.status_karyawan != "KELUAR" || karyawan.status_karyawan IS NULL', 'AND');
    $db->customWhere('r_diklat.id IS NULL', 'AND');


    if (isset($params['karyawan_id']) && !empty($params['karyawan_id'])) {
        $db->where("karyawan.id","=",$params["karyawan_id"]);
    }
    if (isset($params['jenis_pelatihan_id']) && !empty($params['jenis_pelatihan_id'])) {
        $db->where("pelatihan_id","=",$params["jenis_pelatihan_id"]);
    }
    if (isset($params['sub_bagian_id']) && !empty($params['sub_bagian_id'])) {
        $getAllSo = getAllSo();
        $get_Id = buildTreeV2($getAllSo,$params['sub_bagian_id']);
        $db->customWhere("r_jabatan.m_so_id IN (" . implode(",", $get_Id) . ")", "AND");
    }

    $standart = $db->findAll();

    $arr_data = [];
    foreach ($standart as $key => $value) {
        $arr_data[$value->karyawan_id]["nama"] = $value->nama;
        $arr_data[$value->karyawan_id]["jabatan"] = $value->nama_jabatan;
        $arr_data[$value->karyawan_id]["pelatihan"][] = $value; 
    }
    foreach ($arr_data as $key => $value) {
        $arr_data[$key]["rowspan"] = count($value["pelatihan"]);
        if (count($arr_data[$key]["pelatihan"]) > 0 ) {
            foreach ($arr_data[$key]["pelatihan"] as $k => $v) {
                if ($k == 0) {
                    $arr_data[$key]["index"] = $v;
                    unset($arr_data[$key]["pelatihan"][0]);
                }
            }
        }
    }
   
    // print_die($arr_data);die();
    if (isset($params['export']) && $params['export'] == 1) {
        $view    = twigView();
        $content = $view->fetch('laporan/l_pelatihan.html', [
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
        $content = $view->fetch('laporan/l_pelatihan.html', [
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
