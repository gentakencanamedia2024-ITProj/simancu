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
        "kode"  => "required",
        "keterangan"  => "required",
    );
    GUMP::set_field_name("kode", "Kode Kalender");
    GUMP::set_field_name("keterangan", "Keterangan");
    $cek = validate($data, $validasi, $custom);
    return $cek;
}
/**
 * Ambil semua m kalender
 */
$app->get("/m_kalender/index", function ($request, $response) {
    $params = $request->getParams();
    $db     = $this->db;
            $db->select("*")
        ->from("m_kalender");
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
    return successResponse($response, ["list" => $models, "totalItems" => $totalItem]);
});
/**
 * Save m kalender
 */
$app->post("/m_kalender/save", function ($request, $response) {
    $data     = $request->getParams();
    $db       = $this->db;
    $validasi = validasi($data);
    if ($validasi !== true) {
        return unprocessResponse($response, $validasi);
    }
    try {
        $setartDate = date('d-m-Y', strtotime($data['periode']['startDate']));
        $dateNow    = date('d-m-Y');

        // FORMAT DAN MEMASUKKAN DAFTAR HARI KE ARRAY
        $startDate  = strtotime($data['periode']['startDate']);
        $endDate    = strtotime($data['periode']['endDate']);

        $initDay    = $startDate;
        $listDay    = [];

        // MENGHITUNG SELISIH HARI
        $selisih = round( ( $endDate - $startDate ) / (3600*24) );

        for($i=0; $i<$selisih; $i++) {
            $curDay       = date('Y-m-d', $initDay);
            $listDay[$i]  = $curDay;
            $initDay      = strtotime($curDay . " +1 day");
        }

        $params = [
            'kode'        => $data['kode'],
            'tgl_mulai'   => date('Y-m-d', $startDate),
            'tgl_selesai' => date('Y-m-d', $endDate),
            'keterangan'  => $data['keterangan'],
            'is_deleted'  => 0,
        ];
        if (isset($data["id"])) {
            $model = $db->update("m_kalender", $params, ["id" => $data["id"]]);
            $delete = $db->delete('m_kalender_detail', array('m_kalender_id' => $model->id));
        } else {
            $model = $db->insert("m_kalender", $params);
        }

        // MEMBUAT QUERY SENDIRI DAN MENJALANKANNYA DENGAN $db->run();
        $query = "INSERT INTO m_kalender_detail (m_kalender_id, tgl) VALUES ";
        $listValue=[];
        foreach($listDay as $val){
          $listValue[] = "('$model->id', '$val')";
        }

        $query .= implode(',', $listValue);
        $query .= ";";

        $insertDetail = $db->run($query);

        return successResponse($response, $model);
    } catch (Exception $e) {
        return unprocessResponse($response, ["terjadi masalah pada server"]);
    }
    
});
/**
 * Save status m kalender
 */
$app->post("/m_kalender/saveStatus", function ($request, $response) {
    $data     = $request->getParams();
    $db       = $this->db;
    $validasi = validasi($data);
    if ($validasi !== true) {
        return unprocessResponse($response, $validasi);
    }
    try {
        $model = $db->update("m_kalender", $data, ["id" => $data["id"]]);
        return successResponse($response, $model);
    } catch (Exception $e) {
        return unprocessResponse($response, ["terjadi masalah pada server"]);
    }
});

/**
 * Hapus Kalender
 */
$app->post("/m_kalender/delete", function ($request, $response) {
    $data = $request->getParams();
    $db = $this->db;
    try {
        $delete = $db->delete('m_kalender_detail', array('m_kalender_id' =>  $data["id"]));
        $model = $db->delete("m_kalender", ["id" => $data["id"]]);
        return successResponse($response, $model);
    } catch (Exception $e) {
        return unprocessResponse($response, ["terjadi masalah pada server"]);
    }
    return unprocessResponse($response, $validasi);
});

/**
 * Generate Kode Kalender
 */
$app->get("/m_kalender/generate_kode", function($request, $response){
  $db = $this->db;
  $model  = $db->find("SELECT MAX(kode) as kode FROM m_kalender");
  $kode   = generate_kode("KLN", $model->kode, 4);
  return json_encode(['kode' => $kode]);
});
