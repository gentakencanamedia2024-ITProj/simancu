<?php

$app->get('/l_jobdesk/laporan', function ($request, $response) {
    $params = $request->getParams();
    $db     = $this->db;

    $db->select('karyawan.nama,karyawan.r_jabatan_id,r_jabatan.m_jabatan_id,m_jabatan.nama as nama_jabatan,r_jabatan.status_karyawan,m_so.nama as sub_bagian')
        ->from('karyawan')
        ->innerJoin('r_jabatan', 'r_jabatan.id = karyawan.r_jabatan_id AND r_jabatan.status = "SK" ')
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

    $karyawan = $db->findAll();

    $db->select('m_pekerjaan.id, m_pekerjaan.jabatan_id, m_pekerjaan.keterangan')
        ->from('m_pekerjaan');

    $pekerjaan = $db->findAll();

    foreach ($karyawan as $key => $value) {
        foreach ($pekerjaan as $val) {

            if ($value->m_jabatan_id == $val->jabatan_id) {
                $karyawan[$key]->pekerjaan[] = $val;
                $karyawan[$key]->rowspan     = count($karyawan[$key]->pekerjaan);
            }
        }
    }

    $data = [
        'model' => $karyawan

    ];

    if (isset($params['export']) && $params['export'] == 1) {
        $view    = twigView();
        $content = $view->fetch('laporan/jobdesk.html', [
            "data" => $data,
            "nama_karyawan" => (isset($params["nama_karyawan"]) && $params["nama_karyawan"] != '') ? $params["nama_karyawan"] : "SEMUA KARYAWAN",
            "nama_sub_bagian" => (isset($params["nama_sub_bagian"]) && $params["nama_sub_bagian"] != '') ? $params["nama_sub_bagian"] : "SEMUA SUB BAGIAN",
            "css"  => modulUrl() . '/assets/css/style.css',
            "user" => $_SESSION["user"],
            
        ]);
        header("Content-type: application/vnd.ms-excel");
        header("Content-Disposition: attachment;Filename=laporan-jobdesk.xls");
        echo $content;
    } elseif (isset($params['print']) && $params['print'] == 1) {
        $view    = twigView();
        $content = $view->fetch('laporan/jobdesk.html', [
            "data" => $data,
            "nama_karyawan" => (isset($params["nama_karyawan"]) && $params["nama_karyawan"] != '') ? $params["nama_karyawan"] : "SEMUA KARYAWAN",
            "nama_sub_bagian" => (isset($params["nama_sub_bagian"]) && $params["nama_sub_bagian"] != '') ? $params["nama_sub_bagian"] : "SEMUA SUB BAGIAN",
            "css"  => modulUrl() . '/assets/css/style.css',
            "user" => $_SESSION["user"],
        ]);
        echo $content;
        echo '<script type="text/javascript">window.print();setTimeout(function () { window.close(); }, 500);</script>';
    } else {
        return successResponse($response, $karyawan);
    }
});
