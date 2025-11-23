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
        "no_telepon"  => "required",
        "email"  => "required",
    );
    GUMP::set_field_name("kode", "Kode Departemen");
    GUMP::set_field_name("nama", "Nama Departemen");
    GUMP::set_field_name("no_telepon", "Nomor Telepon");
    GUMP::set_field_name("email", "Alamat Email");
    $cek = validate($data, $validasi, $custom);
    return $cek;
}
/**
 * Ambil semua m departemen
 */
$app->get("/m_departemen/index", function ($request, $response) {
    $params = $request->getParams();
    $db     = $this->db;

    $db->select("m_departemen.*,m_so.nama as nama_so")
    ->from('m_departemen')
    ->join("left join", "m_so", "m_so.id=m_departemen.m_so_id");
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
      $value->m_so_id = $db->find('select * from m_so where id = '.$value->m_so_id);
    }
    return successResponse($response, ["list" => $models, "totalItems" => $totalItem]);
});
/**
 * Save m departemen
 */
$app->post("/m_departemen/save", function ($request, $response) {
    $data     = $request->getParams();
    $db       = $this->db;
    $validasi = validasi($data);
    if ($validasi !== true) {
        return unprocessResponse($response, $validasi);
    }
    try {
        $data['m_so_id'] = $data['m_so_id']['id'];
        if (isset($data["id"])) {
            $model = $db->update("m_departemen", $data, ["id" => $data["id"]]);
        } else {
            $model = $db->insert("m_departemen", $data);
        }
        return successResponse($response, $model);
    } catch (Exception $e) {
        return unprocessResponse($response, ["terjadi masalah pada server"]);
    }
});
/**
 * Save status m departemen
 */
$app->post("/m_departemen/saveStatus", function ($request, $response) {
    $data     = $request->getParams();
    $db       = $this->db;
    $validasi = validasi($data);
    if ($validasi !== true) {
        return unprocessResponse($response, $validasi);
    }
    try {
        $data['m_so_id'] = $data['m_so_id']['id'];
        $model = $db->update("m_departemen", $data, ["id" => $data["id"]]);
        return successResponse($response, $model);
    } catch (Exception $e) {
        return unprocessResponse($response, ["terjadi masalah pada server"]);
    }
});

/**
 * Hapus Dep
 */
$app->post("/m_departemen/delete", function ($request, $response) {
    $data = $request->getParams();
    $db = $this->db;
    try {
        $model = $db->delete("m_departemen", ["id" => $data["id"]]);
        return successResponse($response, $model);
    } catch (Exception $e) {
        return unprocessResponse($response, ["terjadi masalah pada server"]);
    }
    return unprocessResponse($response, $validasi);
});


/**
 * Ambil Struktur Organisasi
 */
$app->get("/m_departemen/listSO", function ($request, $response) {
    $params = $request->getParams();
    $db = $this->db;
    $db->select("*")
        ->from("m_so");
    $models = $db->findAll();
    return successResponse($response, $models);
});
/**
 * Generate Kode Departemen
 */
$app->get("/m_departemen/generate_kode", function($request, $response){
  $db = $this->db;
  $kode = generate_kodedep();
  return json_encode(['kode' => $kode]);
});