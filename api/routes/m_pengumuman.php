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
       "judul"  => "required",
       "tanggal"  => "required",
       "isi"  => "required",
   );

    GUMP::set_field_name("kode", "Kode Pengumuman");
    GUMP::set_field_name("judul", "Judul Pengumuman");
    GUMP::set_field_name("tanggal", "Tanggal");
    GUMP::set_field_name("isi", "Isi");
    $cek = validate($data, $validasi, $custom);
    return $cek;
}
/**
 * Ambil semua t pengumuman
 */
$app->get("/m_pengumuman/index", function ($request, $response) {
    $params = $request->getParams();
    $db     = $this->db;
    $db->select("*")
    ->from("t_pengumuman");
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
 * Save t pengumuman
 */
$app->post("/m_pengumuman/save", function ($request, $response) {
    $data     = $request->getParams();
    $db       = $this->db;
    $validasi = validasi($data);
    if ($validasi !== true) {
        return unprocessResponse($response, $validasi);
    }
    try {
        $tanggal  = strtotime($data['tanggal']);
        $data['tanggal'] = date('Y-m-d', $tanggal);
        if (isset($data["id"])) {
            $model = $db->update("t_pengumuman", $data, ["id" => $data["id"]]);
        } else {
            $model = $db->insert("t_pengumuman", $data);
        }
        return successResponse($response, $model);
    } catch (Exception $e) {
        return unprocessResponse($response, ["terjadi masalah pada server"]);
    }
});
/**
 * Save status t pengumuman
 */
$app->post("/m_pengumuman/saveStatus", function ($request, $response) {
    $data     = $request->getParams();
    $db       = $this->db;
    $validasi = validasi($data);
    if ($validasi !== true) {
        return unprocessResponse($response, $validasi);
    }
    try {
        $model = $db->update("t_pengumuman", $data, ["id" => $data["id"]]);
        return successResponse($response, $model);
    } catch (Exception $e) {
        return unprocessResponse($response, ["terjadi masalah pada server"]);
    }
});

/**
 * Hapus Pengumuman
 */
$app->post("/m_pengumuman/delete", function ($request, $response) {
    $data = $request->getParams();
    $db = $this->db;
    try {
        $model = $db->delete("t_pengumuman", ["id" => $data["id"]]);
        return successResponse($response, $model);
    } catch (Exception $e) {
        return unprocessResponse($response, ["terjadi masalah pada server"]);
    }
    return unprocessResponse($response, $validasi);
});

/**
 * Generate Kode Pengumuman
 */
$app->get("/m_pengumuman/generate_kode", function($request, $response){
  $db = $this->db;
  $model  = $db->find("SELECT MAX(kode) as kode FROM t_pengumuman");
  $kode   = generate_kode("PNG", $model->kode, 4);
  return json_encode(['kode' => $kode]);
});