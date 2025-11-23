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
        "nama"              => "required",
        // "keterangan"        => "required",
        "jenis"             => "required",
        "penyelenggara"     => "required",
    );

    GUMP::set_field_name("nama", "Nama Pelatihan");
    GUMP::set_field_name("keterangan", "Keterangan");
    GUMP::set_field_name("jenis", "Jenis Pelatihan");
    GUMP::set_field_name("penyelenggara", "Penyelenggara");
    $cek = validate($data, $validasi, $custom);
    return $cek;
}
/**
 * Ambil semua m pelatihan
 */
$app->get("/m_pelatihan/index", function ($request, $response) {
    $params = $request->getParams();
    $db     = $this->db;
            $db->select("*")
        ->from("m_pelatihan");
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
 * Save m pelatihan
 */
$app->post("/m_pelatihan/save", function ($request, $response) {
    $data     = $request->getParams();
    $data['is_deleted'] = 0;
    $db       = $this->db;
    $validasi = validasi($data);
    if ($validasi !== true) {
        return unprocessResponse($response, $validasi);
    }
    try {
        if (isset($data["id"])) {
            $model = $db->update("m_pelatihan", $data, ["id" => $data["id"]]);
        } else {
            $model = $db->insert("m_pelatihan", $data);
        }
        return successResponse($response, $model);
    } catch (Exception $e) {
        return unprocessResponse($response, ["terjadi masalah pada server"]);
    }
});
/**
 * Save status m pelatihan
 */
$app->post("/m_pelatihan/saveStatus", function ($request, $response) {
    $data     = $request->getParams();
    $db       = $this->db;
    $validasi = validasi($data);
    if ($validasi !== true) {
        return unprocessResponse($response, $validasi);
    }
    $cek = $db->select("m_pelatihan.*, r_diklat.m_pelatihan_id")
              ->from('m_pelatihan')
              ->join("inner join", "r_diklat", "r_diklat.m_pelatihan_id = m_pelatihan.id")
              ->where("r_diklat.m_pelatihan_id","=", $data['id'])
              ->limit(1)
              ->findAll();
    if (!empty($cek)) {
        return unprocessResponse($response, ["Pelatihan sedang digunakan"] );
    }
    try {
        $model = $db->update("m_pelatihan", $data, ["id" => $data["id"]]);
        return successResponse($response, $model);
    } catch (Exception $e) {
        return unprocessResponse($response, ["terjadi masalah pada server"]);
    }
});

/**
 * Hapus Asuransi
 */
$app->post("/m_pelatihan/delete", function ($request, $response) {
    $data = $request->getParams();
    $db = $this->db;
    try {
        $model = $db->delete("m_pelatihan", ["id" => $data["id"]]);
        return successResponse($response, $model);
    } catch (Exception $e) {
        return unprocessResponse($response, ["terjadi masalah pada server"]);
    }
    return unprocessResponse($response, $validasi);
});