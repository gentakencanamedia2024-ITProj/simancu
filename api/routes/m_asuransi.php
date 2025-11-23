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
    );
    GUMP::set_field_name("premi_tahunan", "Premi Tahunan");
    $cek = validate($data, $validasi, $custom);
    return $cek;
}
/**
 * Ambil semua m asuransi
 */
$app->get("/m_asuransi/index", function ($request, $response) {
    $params = $request->getParams();
    $db     = $this->db;
        $db->select("*")
        ->from("m_asuransi");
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
 * Save m asuransi
 */
$app->post("/m_asuransi/save", function ($request, $response) {
    $data     = $request->getParams();
    $data['form']['is_deleted'] = 0;
    $db       = $this->db;
    $validasi = validasi($data['form']);
    if ($validasi !== true) {
        return unprocessResponse($response, $validasi);
    }
    try {
        if (isset($data["form"]["id"])) {
            $model = $db->update("m_asuransi", $data["form"], ["id" => $data["form"]["id"]]);
        } else {
            $model = $db->insert("m_asuransi", $data["form"]);
        }

        if (!empty($data['detManfaat'])) {
            foreach ($data['detManfaat'] as $vals) {
                $vals['asuransi_id'] = $model->id;
                if (!empty($vals["keterangan"])) {
                    if(isset($vals['id'])){
                        $models = $db->update('m_manfaat_asuransi', $vals,array('id' => $vals['id']));
                    }else {                                           
                        $models = $db->insert('m_manfaat_asuransi', $vals);
                    }
                }
            }
        } 
        return successResponse($response, $model);
    } catch (Exception $e) {
        return unprocessResponse($response, ["terjadi masalah pada server"]);
    }
});

/**
 * Save status m asuransi
 */
$app->post("/m_asuransi/saveStatus", function ($request, $response) {
    $data     = $request->getParams();
    $db       = $this->db;
    $validasi = validasi($data);
    if ($validasi !== true) {
        return unprocessResponse($response, $validasi);
    }
    try {
        $model = $db->update("m_asuransi", $data, ["id" => $data["id"]]);
        return successResponse($response, $model);
    } catch (Exception $e) {
        return unprocessResponse($response, ["terjadi masalah pada server"]);
    }
});

/**
 * Hapus Asuransi
 */
$app->post("/m_asuransi/delete", function ($request, $response) {
    $data = $request->getParams();
    $db = $this->db;
    try {
        $delete = $db->delete('m_manfaat_asuransi', ["asuransi_id" => $data["id"]]);
        $model = $db->delete("m_asuransi", ["id" => $data["id"]]);
        return successResponse($response, $model);
    } catch (Exception $e) {
        return unprocessResponse($response, ["terjadi masalah pada server"]);
    }
    return unprocessResponse($response, $validasi);
});

$app->post('/m_asuransi/detailMan', function ($request, $response) {
    $db = $this->db;
    $params = $request->getParams();

    $manfaat = $db->select('*')
    ->from('m_manfaat_asuransi')
    ->where('asuransi_id', '=', $params['id'])
    ->findAll();

    return successResponse($response, ["manfaat" => $manfaat]);
});
/**
 * Hapus Manfaat Detail
 */
$app->delete('/m_asuransi/deleteDetail/{id}', function ($request, $response) {
    $db = $this->db;
    try {
        $delete = $db->delete('m_manfaat_asuransi', array('id' => $request->getAttribute('id')));
        return successResponse($response, ['data berhasil dihapus']);
    } catch (Exception $e) {
        return unprocessResponse($response, ['data tidak bisa dihapus, data ini sedang digunakan master lain']);
    }
});