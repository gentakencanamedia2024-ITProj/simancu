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
         "nama"  => "required",
    );
    GUMP::set_field_name("kode", "Kode Bank");
    GUMP::set_field_name("nama", "Nama Bank");
    $cek = validate($data, $validasi, $custom);
    return $cek;
}
/**
 * Ambil semua m bank
 */
$app->get("/m_bank/index", function ($request, $response) {
    $params = $request->getParams();
    $db     = $this->db;
            $db->select("*")
            ->from("m_bank");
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
 * Save m bank
 */
$app->post("/m_bank/save", function ($request, $response) {
    $data     = $request->getParams();
    $db       = $this->db;
    $validasi = validasi($data);
    if ($validasi !== true) {
        return unprocessResponse($response, $validasi);
    }
    try {
        $data['is_deleted'] = 0;
        if (isset($data["id"])) {
            $model = $db->update("m_bank", $data, ["id" => $data["id"]]);
        } else {
            $model = $db->insert("m_bank", $data);
        }
        return successResponse($response, $model);
    } catch (Exception $e) {
        return unprocessResponse($response, ["terjadi masalah pada server"]);
    }
});
/**
 * Save status m bank
 */
$app->post("/m_bank/saveStatus", function ($request, $response) {
    $data     = $request->getParams();
    $db       = $this->db;
    $validasi = validasi($data);
    if ($validasi !== true) {
        return unprocessResponse($response, $validasi);
    }
    try {
        $model = $db->update("m_bank", $data, ["id" => $data["id"]]);
        return successResponse($response, $model);
    } catch (Exception $e) {
        return unprocessResponse($response, ["terjadi masalah pada server"]);
    }
});

/**
 * Hapus Bank
 */
$app->post("/m_bank/delete", function ($request, $response) {
    $data = $request->getParams();
    $db = $this->db;
    try {
        $model = $db->delete("m_bank", ["id" => $data["id"]]);
        return successResponse($response, $model);
    } catch (Exception $e) {
        return unprocessResponse($response, ["terjadi masalah pada server"]);
    }
    return unprocessResponse($response, $validasi);
});

/**
 * Generate Kode Bank
 */
$app->get("/m_bank/generate_kode", function($request, $response){
  $db = $this->db;
  $model  = $db->find("SELECT MAX(kode) as kode FROM m_bank");
  $kode   = generate_kode("BANK", $model->kode, 4);
  return json_encode(['kode' => $kode]);
});