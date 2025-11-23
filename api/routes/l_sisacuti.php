<?php

$app->get("/l_sisacuti/getSelectCuti", function ($request, $response) {
    $db = $this->db;

    $db->select("*")
        ->from("m_cuti")
        ->where("m_cuti.is_deleted","=",0);
    
    $model = $db->findAll();

    return successResponse($response, $model);
});

$app->get('/l_sisacuti/laporan', function ($request, $response) {
    $params = $request->getParams();
    $db     = $this->db;
    $db->select('karyawan.id as karyawan_id, karyawan.nama as nama_karyawan,karyawan.r_jabatan_id,r_jabatan.m_jabatan_id,m_jabatan.nama as nama_jabatan,r_jabatan.status_karyawan,m_so.nama as sub_bagian,r_jabatan.tgl_mulai')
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
    if (isset($params["allPeriode"]) && $params["allPeriode"] == 'false' ) {
         $db->customWhere("(t_ijin.tgl_mulai BETWEEN '".$params["startDate"]."'  AND '".$params["endDate"]."' ) OR  (t_ijin.tgl_selesai BETWEEN '".$params["startDate"]."' AND '".$params["endDate"]."' ) OR ('".$params["startDate"]."'  BETWEEN t_ijin.tgl_mulai  AND t_ijin.tgl_selesai ) OR ('".$params["endDate"]."'  BETWEEN t_ijin.tgl_mulai  AND t_ijin.tgl_selesai ) ", "AND");
    }
    if (isset($params['tipe_ijin']) && !empty($params['tipe_ijin'])) {
        $db->where("t_ijin.ijin","=",$params["tipe_ijin"]);
    }
    $findijin = $db->findAll();
    $arr_data = [];
    foreach ($findijin as $key => $value) {
        //get all cuti
        $db->select("m_cuti.*")
        ->from("m_cuti")
        ->customWhere("tgl_aktif <= '".date("Y-m-d")."' AND tgl_nonaktif >= '".date("Y-m-d")."'  ","AND")
        ->where("m_cuti.is_deleted", "=", 0)
        ->andWhere("m_cuti.type", "=", 'reguler');

        if (isset($params['nama_cuti']) && !empty($params['nama_cuti'])) {
            $db->where("m_cuti.id","=",$params["nama_cuti"]);
        } 
        $cuti = $db->findAll();
        
        $tahun_depan =date('Y', strtotime('+1 year'));

        $sum = 0;
        foreach ($cuti as $key => $val) {
            $val->tgl_awal_cuti = date("Y-m-d",strtotime($val->tgl_aktif));
            $val->tgl_akhir_cuti = date("Y-m-d",strtotime($val->tgl_nonaktif));
            //get sisa
            $getSisa = $db->select("COUNT(t_ijin_detail.tgl) as total_cuti")
            ->from("t_ijin")
            ->leftJoin("t_ijin_detail","t_ijin_detail.t_ijin_id = t_ijin.id")
            ->where("t_ijin.karyawan_id","=",$value->karyawan_id)
            ->andWhere("t_ijin.status","=",'approve')
            ->where("m_cuti_id","=",$val->id)
            ->where("t_ijin_detail.tgl",">=",$val->tgl_awal_cuti)
            ->where("t_ijin_detail.tgl","<=",$val->tgl_akhir_cuti)
            ->find();

            $val->ambil_cuti = isset($getSisa->total_cuti) ? $getSisa->total_cuti : 0;
            $val->sisa_cuti = $val->lama - $val->ambil_cuti;
            $sum += $val->sisa_cuti;
            $arr_data[$value->karyawan_id]["id_karyawan"] = $value->karyawan_id;
            $arr_data[$value->karyawan_id]["nama"] = $value->nama_karyawan;
            $arr_data[$value->karyawan_id]["nama_jabatannya"] = $value->nama_jabatan;
            $arr_data[$value->karyawan_id]["nama_sub_bagiannya"] = $value->sub_bagian;
            $arr_data[$value->karyawan_id]["totalsisacuti"] = $sum;
            $arr_data[$value->karyawan_id]["detail"][] = $val;
            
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
        $getdetailcuti = $db->select("t_ijin.keterangan as ket_cuti,t_ijin.tgl_mulai as mulai_cuti, t_ijin.tgl_selesai as selesai_cuti,m_cuti.nama as nama_cuti, m_cuti.type")
            ->from("t_ijin")
            ->leftJoin("m_cuti","m_cuti.id = t_ijin.m_cuti_id")
            ->where("t_ijin.karyawan_id","=",$value['id_karyawan'])
            ->andWhere("t_ijin.ijin","=",'Cuti')
            ->andWhere("t_ijin.status","=",'approve')
            ->andWhere("m_cuti.type","=",'reguler')
            ->findAll();
        foreach ($getdetailcuti as $key => $vals) {
            $arr_data[$value['id_karyawan']]["riwayatcuti"][] = $vals;
        }
    }
    if (isset($params['export']) && $params['export'] == 1) {
        $view    = twigView();
        $content = $view->fetch('laporan/l_sisacuti.html', [
            "data" => $arr_data,
            "nama_karyawan" => (isset($params["nama_karyawan"]) && $params["nama_karyawan"] != '') ? $params["nama_karyawan"] : "SEMUA KARYAWAN",
            "nama_sub_bagian" => (isset($params["nama_sub_bagian"]) && $params["nama_sub_bagian"] != '') ? $params["nama_sub_bagian"] : "SEMUA SUB BAGIAN",
            "user" => $_SESSION["user"],
        ]);
        header("Content-type: application/vnd.ms-excel");
        header("Content-Disposition: attachment;Filename=laporan-sisa-cuti.xls");
        echo $content;
    } elseif (isset($params['print']) && $params['print'] == 1) {
        $view    = twigView();
        $content = $view->fetch('laporan/l_sisacuti.html', [
            "data" => $arr_data,
            "nama_karyawan" => (isset($params["nama_karyawan"]) && $params["nama_karyawan"] != '') ? $params["nama_karyawan"] : "SEMUA KARYAWAN",
            "nama_sub_bagian" => (isset($params["nama_sub_bagian"]) && $params["nama_sub_bagian"] != '') ? $params["nama_sub_bagian"] : "SEMUA SUB BAGIAN",
            "user" => $_SESSION["user"],
        ]);
        echo $content;
        echo '<script type="text/javascript">window.print();setTimeout(function () { window.close(); }, 500);</script>';
    } else {
        return successResponse($response, $arr_data);
    }
});
