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
        "type"  => "required",
        // "level" => "required",
    );
    GUMP::set_field_name("nama", "Nama");
    GUMP::set_field_name("type", "Tipe");
    GUMP::set_field_name("level", "Level");
    $cek = validate($data, $validasi, $custom);
    return $cek;
}
/**
 * Ambil semua m so
 */
$app->get("/m_struktur_organisasi/index", function ($request, $response) {
    $params = $request->getParams();
    // print_r($params);
    $db = $this->db;
    $db->select("m_so.*,parent.nama as nama_parent")
        ->from("m_so")
        ->leftJoin("m_so as parent", "parent.id = m_so.parent_id");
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
                $sort .= " ASC";
            } else {
                $sort .= " DESC";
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
    $models = $db->findAll();
    foreach ($models as $key => $value) {
        $value->parent = ["id" => $value->parent_id, "nama" => $value->nama_parent];
    }
    $totalItem = $db->count();
    return successResponse($response, ["list" => $models, "totalItems" => $totalItem]);
});
/**
 * Save m so
 */
$app->post("/m_struktur_organisasi/save", function ($request, $response) {
    $params = $request->getParams();
    $db     = $this->db;

    // if ($params["type" == 'Organisasi']) {
    $validasi = validasi($params);
    // }
    /*else{
    $validasi = validasi($params,["parent"=>"required"]);
    }*/

    if ($validasi !== true) {
        return unprocessResponse($response, $validasi);
    }

    try {
        if ($params["type"] != "Organisasi") {
            $params["parent_id"] = $params["parent"]["id"];
        }
        if (isset($params["id"])) {
            $model = $db->update("m_so", $params, ["id" => $params["id"]]);
        } else {
            $model = $db->insert("m_so", $params);
        }
        return successResponse($response, $model);
    } catch (Exception $e) {
        return unprocessResponse($response, ["terjadi masalah pada server"]);
    }
});
/**
 * Save status m so
 */
$app->post("/m_struktur_organisasi/saveStatus", function ($request, $response) {
    $data     = $request->getParams();
    $db       = $this->db;
   /* $validasi = validasi($data);
    if ($validasi !== true) {
        return unprocessResponse($response, $validasi);
    }*/
    $cek = $db->select("m_so.*, r_jabatan.m_so_id")
              ->from('m_so')
              ->join("inner join", "r_jabatan", "r_jabatan.m_so_id = m_so.id")
              ->where("r_jabatan.m_so_id","=", $data['id'])
              ->limit(1)
              ->findAll();
    if (!empty($cek)) {
        return unprocessResponse($response, ["Struktur Organisasi sedang digunakan"] );
    }else {
        $cekparent  = $db->select("*")
                    ->from('m_so')
                    ->where("m_so.parent_id","=", $data['id'])
                    ->limit(1)
                    ->findAll();
        if (!empty($cekparent)) {
            return unprocessResponse($response, ["Struktur Organisasi sedang digunakan"] );
        }
    }
    try {
        $model = $db->update("m_so", $data, ["id" => $data["id"]]);
        return successResponse($response, $model);
    } catch (Exception $e) {
        return unprocessResponse($response, ["terjadi masalah pada server"]);
    }

});
/**
 * Hapus so
 */
$app->post("/m_struktur_organisasi/delete", function ($request, $response) {
    $data = $request->getParams();
    $db   = $this->db;
    try {
        $model = $db->delete("m_so", ["id" => $data["id"]]);
        return successResponse($response, $model);
    } catch (Exception $e) {
        return unprocessResponse($response, ["terjadi masalah pada server"]);
    }
    return unprocessResponse($response, $validasi);
});

$app->get("/m_struktur_organisasi/generate_kode", function ($request, $response) {
    $db   = $this->db;
    $kode = generate_kodeso();
    return json_encode(['kode' => $kode]);
});

$app->get("/m_struktur_organisasi/getListParent", function ($request, $response) {
    $db = $this->db;

    $db->select("m_so.*")
        ->from("m_so")
        ->where("m_so.is_deleted","=",0);
    $model = $db->findAll();

    return successResponse($response, $model);
});

$app->get("/m_struktur_organisasi/getSelectBagian", function ($request, $response) {
    $db = $this->db;

    $db->select("m_so.*")
        ->from("m_so")
        ->where("m_so.is_deleted","=",0);
    if (isset($_SESSION["user"]["so_id"]) && !empty($_SESSION["user"]["so_id"])) {
        $getAllSo = getAllSo();
        $get_Id = buildTreeV2($getAllSo,$_SESSION["user"]["so_id"]);
        $db->customWhere("m_so.id IN (" . implode(",", $get_Id) . ")", "AND");
    }
    $model = $db->findAll();

    return successResponse($response, $model);
});

$app->get("/m_struktur_organisasi/getChart", function ($request, $response) {

    $params = $request->getParams();
    $db     = $this->db;
    $db->select("m_so.*,parent.nama as nama_parent,parent.type as parent_type")
        ->from("m_so")
        ->leftJoin("m_so as parent", "parent.id = m_so.parent_id")
        ->where("m_so.is_deleted", "=", 0);
    $db->orderBy("m_so.level");
    $allso = $db->findAll();

    $arr_children = []; $arr_chart = []; $arr_node = [];
    foreach ($allso as $key => $value) {
        if ($value->type != 'Organisasi') {
            $arr_children[$value->parent_id][] = $value;
            $arr_chart[]                       = array(
                $value->parent_id,
                $value->id,
            );


            if ($value->level==4) {
                $arr_node[] = array(
                    "id"     => $value->id,
                    "name"   => $value->nama,
                    "level"  => $value->level,
                    // 'height' => 15,
                    // 'width'  => 30,
                );
            }else{
                $arr_node[] = array(
                    "id"     => $value->id,
                    "name"   => $value->nama, 
                    "level"  => $value->level
                );
            }
        } else {
            $arr_node[] = array(
                "id"    => $value->id,
                "name"  => $value->nama,
                "level" => $value->level,
            );

            $arr_chart[] = array(
                $value->id,
                $value->id,
            );
        }
    };

    return successResponse($response, ["data" => $arr_chart, "node" => $arr_node]);

});



$app->get("/m_struktur_organisasi/getChartV2", function ($request, $response) {
    $params = $request->getParams();
    $db     = $this->db;
    $db->select("id,nama as name,parent_id")
        ->from("m_so")
        ->where("is_deleted","=",0);
    $allmenu = $db->findAll();

    $get_Id = generateSo($allmenu);
    $arr2 = strukturChart($get_Id);

    $arr_data = array();
    foreach ($get_Id as $key => $value) {
        // if ($key==0) {
            $arr_data["name"] = $get_Id[$key]->name;
            $arr_data["children"] = $get_Id[$key]->children;
        // }
    }
    // $arr_data["name"] = $get_Id[1]->name;
    // $arr_data["children"] = $get_Id[1]->children;
    return successResponse($response, $arr_data);
});

