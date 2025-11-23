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
         "nama"  => "required",
         "lama"  => "required",
         "tgl_aktif"  => "required",
         "tgl_nonaktif"  => "required"
    );
    GUMP::set_field_name("nama", "Nama Cuti");
    GUMP::set_field_name("lama", "Lama Cuti");
    GUMP::set_field_name("tgl_aktif", "Tanggal Aktif Cuti ");
    GUMP::set_field_name("tgl_nonaktif", "Tanggal Non Aktif Cuti");
    $cek = validate($data, $validasi, $custom);
    return $cek;
}
$app->get("/m_cuti/listCuti", function ($request, $response) {
    $params = $request->getParams();
    $db     = $this->db;
            $db->select("*")
            ->from("m_cuti")
            ->where("is_deleted","=",0);
    $models = $db->findAll();
    return successResponse($response,$models);
    
});

/**
 * Ambil semua m bank
 */
$app->get("/m_cuti/index", function ($request, $response) {
    $params = $request->getParams();
    $db     = $this->db;
            $db->select("*")
            ->from("m_cuti");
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
    foreach ($models as $key => $value) {
        $value->index_tgl_aktif = $value->tgl_aktif;
        $value->index_tgl_nonaktif = $value->tgl_nonaktif;
    }
    return successResponse($response, ["list" => $models, "totalItems" => $totalItem]);
});
/**
 * Save m bank
 */
$app->post("/m_cuti/save", function ($request, $response) {
    $data     = $request->getParams();
    $db       = $this->db;
    $validasi = validasi($data);
    if ($validasi !== true) {
        return unprocessResponse($response, $validasi);
    }
    $cek = $db->select('*')
            ->from('m_cuti')
            ->findAll();
    foreach ($cek as $key => $value) {
        if($value->nama == $data['nama'] && $value->tgl_aktif == $data['tgl_aktif'] && $value->tgl_nonaktif == $data['tgl_nonaktif']){
            return unprocessResponse($response, ["data duplicate"]);
        }
    }
    try {
        $data['is_deleted'] = 0;
        if (isset($data["id"])) {
            $model = $db->update("m_cuti", $data, ["id" => $data["id"]]);
        } else {
            $model = $db->insert("m_cuti", $data);
        }
        return successResponse($response, $model);
    } catch (Exception $e) {
        return unprocessResponse($response, ["terjadi masalah pada server"]);
    }
});
/**
 * Save status m bank
 */
$app->post("/m_cuti/saveStatus", function ($request, $response) {
    $data     = $request->getParams();
    $db       = $this->db;
    $validasi = validasi($data);
    if ($validasi !== true) {
        return unprocessResponse($response, $validasi);
    }
    $cek = $db->select("m_cuti.*, t_ijin.m_cuti_id")
              ->from('m_cuti')
              ->join("inner join", "t_ijin", "t_ijin.m_cuti_id = m_cuti.id")
              ->where("t_ijin.m_cuti_id","=", $data['id'])
              ->limit(1)
              ->findAll();
    if (!empty($cek)) {
        return unprocessResponse($response, ["Cuti sedang digunakan"] );
    }
    try {
        $model = $db->update("m_cuti", $data, ["id" => $data["id"]]);
        return successResponse($response, $model);
    } catch (Exception $e) {
        return unprocessResponse($response, ["terjadi masalah pada server"]);
    }
});

/**
 * Hapus Bank
 */
$app->post("/m_cuti/delete", function ($request, $response) {
    $data = $request->getParams();
    $db = $this->db;
    try {
        $model = $db->delete("m_cuti", ["id" => $data["id"]]);
        return successResponse($response, $model);
    } catch (Exception $e) {
        return unprocessResponse($response, ["terjadi masalah pada server"]);
    }
    return unprocessResponse($response, $validasi);
});

