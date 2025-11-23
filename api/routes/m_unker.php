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
        'nama'                  => 'required',
        'kode'                  => 'required',
        'm_departemen_id'       => 'required',
        'm_so_id'               => 'required',
        'email'                 => 'required',
        'no_telepon'            => 'required',
        'alamat'                => 'required',
        'kompensasi_keterlambatan' => 'required',
    );
    GUMP::set_field_name("nama", "Nama");
    GUMP::set_field_name("kode", "Kode");
    GUMP::set_field_name("m_departemen_id", "Departemen");
    GUMP::set_field_name("m_so_id", "Struktur Organisasi");
    GUMP::set_field_name("email", "Email");
    GUMP::set_field_name("no_telepon", "No Telepon");
    GUMP::set_field_name("alamat", "Alamat");
    GUMP::set_field_name("kompensasi_keterlambatan", "Kompensasi Keterlambatan");
    $cek = validate($data, $validasi, $custom);
    return $cek;
}
/**
 * Ambil semua m unker
 */
$app->get("/m_unker/index", function ($request, $response) {
    $params = $request->getParams();
    $db     = $this->db;
    $db->select("m_unker.*,m_departemen.nama as nama_departemen, m_so.nama as nama_so")
        ->from('m_unker')
        ->join("left join", "m_departemen", "m_departemen.id=m_unker.m_departemen_id")
        ->join("left join", "m_so", "m_so.id=m_unker.m_so_id")
        ->where("m_unker.is_parent", "=", 1);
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
        $value->m_departemen_id = $db->find('select * from m_departemen where id = '.$value->m_departemen_id);
    }
    return successResponse($response, ["list" => $models, "totalItems" => $totalItem]);
});
/**
 * Save m unker
 */
$app->post("/m_unker/save", function ($request, $response) {
    $data     = $request->getParams();
    $db       = $this->db;
    $validasi = validasi($data);
    if ($validasi !== true) {
        return unprocessResponse($response, $validasi);
    }

    try {
        $data['m_so_id'] = $data['m_so_id']['id'];
        $data['m_departemen_id'] = $data['m_departemen_id']['id'];
        if (isset($data["id"])) {
            $model = $db->update("m_unker", $data, ["id" => $data["id"]]);
        } else {
            $model = $db->insert("m_unker", $data);
        }
        return successResponse($response, $model);
    } catch (Exception $e) {
        return unprocessResponse($response, ["terjadi masalah pada server"]);
    }        
});
/**
 * Save status m unker
 */
$app->post("/m_unker/saveStatus", function ($request, $response) {
    $data     = $request->getParams();
    $db       = $this->db;
    $validasi = validasi($data);
    if ($validasi !== true) {
        return unprocessResponse($response, $validasi);
    }

    try {
        $data['m_so_id'] = $data['m_so_id']['id'];
        $data['m_departemen_id'] = $data['m_departemen_id']['id'];
        $model = $db->update("m_unker", $data, ["id" => $data["id"]]);
        return successResponse($response, $model);
    } catch (Exception $e) {
        return unprocessResponse($response, ["terjadi masalah pada server"]);
    }    
});


/**
 * Hapus Unker
 */
$app->post("/m_unker/delete", function ($request, $response) {
    $data = $request->getParams();
    $db = $this->db;
    try {
        $model = $db->delete("m_unker", ["id" => $data["id"]]);
        return successResponse($response, $model);
    } catch (Exception $e) {
        return unprocessResponse($response, ["terjadi masalah pada server"]);
    }
    return unprocessResponse($response, $validasi);
});


/**
 * Ambil Struktur Organisasi
 */
$app->get("/m_unker/listSO", function ($request, $response) {
    $params = $request->getParams();
    $db = $this->db;
    $db->select("*")
        ->from("m_so");
    $models = $db->findAll();
    return successResponse($response, $models);
});
/**
 * Ambil Semua Departemen
 */
$app->get("/m_unker/listDepfilter", function ($request, $response) {
    $params = $request->getParams();
    $db = $this->db;
    $db->select("*")
        ->from("m_departemen");
    $models = $db->findAll();
    return successResponse($response, $models);
});
/**
 * Ambil Departemen berdasarkan SO
 */
$app->get("/m_unker/listDep", function ($request, $response) {
    $params = $request->getParams();
    $db = $this->db;
    $db->select("*")
        ->from("m_departemen")
        ->where("m_so_id", '=', $params['id']);
    $models = $db->findAll();
    return successResponse($response, $models);
});

/**
 * Generate Kode Departemen
 */
$app->get("/m_unker/generate_kode", function($request, $response){
  $db = $this->db;
  $kode = generate_kodeuk();
  return json_encode(['kode' => $kode]);
});