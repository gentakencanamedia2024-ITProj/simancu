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
     'karyawan'   => 'required',
     'periode'   => 'required',
 );
    GUMP::set_field_name("karyawan", "Karyawan");
    GUMP::set_field_name("periode", "Periode");
    $cek = validate($data, $validasi, $custom);
    return $cek;
}
/**
 * Ambil semua t ijin
 */
$app->get("/t_approval_ijin/index", function ($request, $response) {
    $params = $request->getParams();
    $db     = $this->db;
     $db->select('t_ijin.*, karyawan.id as karyawan_id, karyawan.nama as nama_karyawan, karyawan.nip,m_jabatan.nama as nama_jabatan, m_so.nama as nama_subbagian, m_cuti.id as id_cuti, m_cuti.nama as nama_cuti,count(t_ijin_detail.id) as total_hari')
        ->from("t_ijin")
        ->join("LEFT JOIN", "t_ijin_detail", "t_ijin_detail.t_ijin_id = t_ijin.id")
        ->join("LEFT JOIN", "m_cuti", "m_cuti.id = t_ijin.m_cuti_id")
        ->join("LEFT JOIN", "karyawan", "t_ijin.karyawan_id = karyawan.id")
        ->join("LEFT JOIN", "r_jabatan", "karyawan.r_jabatan_id = r_jabatan.id")
        ->join("LEFT JOIN", "m_jabatan", "r_jabatan.m_jabatan_id = m_jabatan.id")
        ->join("LEFT JOIN", "m_so", "r_jabatan.m_so_id = m_so.id");

    $db->customWhere('karyawan.status_karyawan != "KELUAR" || karyawan.status_karyawan IS NULL', 'AND');
    if ($_SESSION["user"]["type"]!="admin") {
        $db->where("karyawan.id","!=",$_SESSION["user"]["id"]);
    }
    /**
     * Filter
     */

    if (isset($_SESSION["user"]["so_id"]) && !empty($_SESSION["user"]["so_id"])) {
        $getAllSo = getAllSo();
        $get_Id = buildTreeV2($getAllSo,$_SESSION["user"]["so_id"]);
        $db->customWhere("r_jabatan.m_so_id IN (" . implode(",", $get_Id) . ")", "AND");
    }

    if (isset($params["filter"])) {
        $filter = (array) json_decode($params["filter"]);
        foreach ($filter as $key => $val) {
            $db->where($key, "LIKE", $val);
        }
    }

    if (isset($params['dateFilter']) && !empty($params['dateFilter'])) {
        $tgls = date('Y-m-d', strtotime($params['dateFilter']));
        $db->customWhere("t_ijin_detail.tgl = '".$tgls."' OR t_ijin.tgl_mulai = '".$tgls."' OR t_ijin.tgl_selesai = '".$tgls."'", "AND");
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

    $db->groupBy('t_ijin.id');
    $db->orderBy('t_ijin.id desc');

    $models    = $db->findAll();
    $totalItem = $db->count();

    foreach ($models as $key => $value) {
      if($value->created_type == 'admin'){
        if($value->status == 'approve'){
          $value->nama_penyetuju = $db->find('select nama from m_user where id = ' . $value->approved_by);
        }else if($value->status == 'reject'){
          $value->nama_penyetuju = $db->find('select nama from m_user where id = ' . $value->rejected_by);
        }
      }else if($value->created_type == 'karyawan'){
        if($value->status == 'approve'){
          $value->nama_penyetuju = $db->find('select nama from karyawan where id = ' . $value->approved_by);
        }else if($value->status == 'reject'){
          $value->nama_penyetuju = $db->find('select nama from karyawan where id = ' . $value->rejected_by);
        }
      }
      $value->is_cuti = (string) $value->is_cuti;
        $value->karyawan = $db->find('select * from karyawan where id = ' . $value->karyawan_id);
        if (!empty($value->id_cuti)) {
             $value->m_cuti_id = ["id"=>$value->id_cuti,"nama"=>$value->nama_cuti];
        }
        $value->jabatan       = $value->nama_jabatan;
        $value->sub_bagian    = $value->nama_subbagian;
        $value->nama_file     = $value->file;
        $value->filepath_ijin = site_url() . '../img/file_ijin/' . $value->karyawan_id . '/' . $value->file;
        
        $value->minDate = date("d/m/Y",strtotime($value->tgl_mulai));
        $value->maxDate = date("d/m/Y",strtotime($value->tgl_selesai));

    }
    return successResponse($response, ["list" => $models, "totalItems" => $totalItem]);
});


//action lama
$app->post('/t_approval_ijin/approval', function ($request, $response) {
    $data = $request->getParams();
    $db   = $this->db;
    $data['approved_by'] = $_SESSION['user']['id'];
    $data['rejected_by'] = $_SESSION['user']['id'];
    $data['alasan'] = isset($data['alasan']) ? $data['alasan'] : '';
    $listID=[];
    foreach($data['form'] as $key => $val){
      if(!empty($val['check']) == 1){
        $listID[] = $val['id'];
      }
    }
    if (sizeof($listID) == 0) {
      return unprocessResponse($response, ['Pilih data dulu']);
    }
    $listID = implode(',', $listID);

    try {

      if ($data['status']=='approve') {
        $sql = "UPDATE t_ijin SET status = '". $data['status'] ."', approved_by = ". $data['approved_by'] ." WHERE id IN (". $listID .")";
      }else{
        $sql = "UPDATE t_ijin SET status = '". $data['status'] ."', rejected_by = ". $data['rejected_by'] .", alasan = '". $data['alasan'] ."' WHERE id IN (". $listID .")";
      }

      $update = $db->run($sql);

      return successResponse($response, $update);
    } catch (Exception $e) {
      return unprocessResponse($response, ['Data Gagal Disimpan']);
    }
});

$app->post('/t_approval_ijin/ganti_status', function ($request, $response) {
    $data = $request->getParams();
    $db   = $this->db;

    if ($data["status"] == 'approve') {
        $data_update['approved_by'] = $_SESSION['user']['id'];
        $data_update["status"] = "approve";
        $data_update["tgl_mulai"] = $data["tgl"]["startDate"];
        $data_update["tgl_selesai"] = $data["tgl"]["endDate"];
        $data_update["created_type"] = $_SESSION['user']['type'];
    }else{
        $data_update['rejected_by'] = $_SESSION['user']['id'];
        $data_update['alasan'] = isset($data['alasan']) ? $data['alasan'] : '';
        $data_update["status"] = "reject";
        $data_update["created_type"] = $_SESSION['user']['type'];
    }
    try {

        $update = $db->update("t_ijin",$data_update,["id"=>$data["id"]]);
        if ($data_update["status"]=="approve") {
            $db->delete("t_ijin_detail",["t_ijin_id"=> $update->id]);
            $begin    = new DateTime($data_update["tgl_mulai"]);
            $plus1day = date('Y-m-d', strtotime( $data_update["tgl_selesai"] . "+1 days"));

            $end = new DateTime($plus1day);

            $period = new DatePeriod($begin, new DateInterval('P1D'), $end);

            foreach ($period as $dt) {
                $insert = array(
                    "t_ijin_id" => $update->id,
                    "tgl" => $dt->format("Y-m-d")
                );
                $db->insert("t_ijin_detail",$insert);
            }
        }
      return successResponse($response, $update);
    } catch (Exception $e) {
      return unprocessResponse($response, ['Data Gagal Disimpan']);
    }
});
