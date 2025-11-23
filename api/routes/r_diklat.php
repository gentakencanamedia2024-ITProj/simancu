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
        'nama' => 'required',
        'm_pelatihan_id' => 'required',
        'tgl_diklat' => 'required',
    );

    GUMP::set_field_name("kode", "No Register");
    GUMP::set_field_name("nama", "Nama Diklat");
    GUMP::set_field_name("m_pelatihan_id", "Nama Pelatihan");
    GUMP::set_field_name("tanggal_diklat", "Tanggal Periode Pelatihan");
    $cek = validate($data, $validasi, $custom);
    return $cek;
}

$app->get('/r_diklat/index', function ($request, $response) {
    $params = $_REQUEST;
    $db     = $this->db;
    $db->select("r_diklat.*, m_pelatihan.nama as nama_jenispelatihan")
        ->from('r_diklat')
        ->join("left join", "m_pelatihan", "m_pelatihan.id = r_diklat.m_pelatihan_id")
        ->where('r_diklat.karyawan_id', '=', $params['id'])
        ->orderBy('id desc');

    $models = $db->findAll();

    // Get list Data
    $listPelatihan      = getDataByID($db, 'm_pelatihan', 'id');
    foreach ($models as $key => $value) {
        $value->m_pelatihan_id       = !empty($listPelatihan[$value->m_pelatihan_id]) ? $listPelatihan[$value->m_pelatihan_id] : [];
        $hei   = $db->select('*')->from('r_file')->where('reff_id', '=', $value->id)->andWhere('reff_type', '=', 'r_diklat')->find();
        $a = !empty($hei->nama) ? $hei->nama : '';
        $value->nama_file = $a;
        $value->filepath_diklat = site_url() . '../img/riwayat_file/' . $value->karyawan_id . '/' . $a;
        if (!empty($hei->nama)) {
            $value->available_file = '1';
            $value->filepath_index = site_url() . '../img/riwayat_file/' . $value->karyawan_id . '/' . $a;
        }
    }
    return successResponse($response, $models);
});

/**
 * Save r Diklat
 */
$app->post("/r_diklat/save", function ($request, $response) {
    $data     = $request->getParams();
    // print_r($data);die();
    $db       = $this->db;
    $validasi = validasi($data);
    if ($validasi !== true) {
        return unprocessResponse($response, $validasi);
    }
    try {
        if(!empty($data['file_diklat']['filesize']) && $data['file_diklat']['filesize'] > 5097152) { //2 MB (size is also in bytes)
            return unprocessResponse($response, ["Gagal Karena Ukuran File melebihi 2 MB"]);
        } else {
            $data['m_pelatihan_id']   = $data['m_pelatihan_id']['id'];
            $data['tanggal_diklat'] = $data['tgl_diklat']['startDate'];
            $data['tanggal_selesai_diklat'] = $data['tgl_diklat']['endDate'];

            if (isset($data["id"])) {
                $model = $db->update("r_diklat", $data, ["id" => $data["id"]]);
                if ($model) {
                    if (!empty($data['file_diklat']['base64'])) {
                        $data['reff_type'] = isset($data['reff_type']) ? $data['reff_type'] : 'r_diklat';
                        $data['reff_id']   = isset($model->id) ? $model->id : '';
                        $folder            = "../img/riwayat_file/" . $data['karyawan_id'] . '/';
                        //hapus file lama
                        $fileLama = $db->select("nama")->from("r_file")
                            ->where("reff_id", "=", $data['id'])
                            ->andWhere("reff_type", "=" , $data['reff_type'])->find();

                        if (!empty($fileLama->nama)) {
                            unlink($folder . $fileLama->nama);
                        }

                        //upload file yg baru
                        if (!is_dir($folder)) {
                            mkdir($folder, 0777);
                        }
                        $simpan_foto = base64ToFile($data['file_diklat'], $folder);
                        $temp        = explode(".", $simpan_foto["fileName"]);
                        $riwfile     = $db->find("select * from r_file order by id desc");
                        $gid         = (isset($riwfile->id)) ? $riwfile->id + 1 : 1;
                        // $newfilename = $gid . "_" . urlParsing($data['file_ijazah']['filename']) . '.' . end($temp);
                        $newfilename = "r_diklat_" . $gid . "." . end($temp);
                        rename($simpan_foto['filePath'], $folder . $newfilename);
                        $data['file'] = $newfilename;

                        // SIMPAN RIWAYAT FILE ===========================
                        $datas = array(
                            'id'          => $gid,
                            'karyawan_id' => $data['karyawan_id'],
                            'nama'        => $newfilename,
                            'reff_type'   => $data['reff_type'],
                            'reff_id'     => $data['reff_id'],
                        );
                        $delete_file = $db->delete('r_file', array('reff_id' => $data['reff_id'], 'reff_type' => $data['reff_type']));
                        $create_file = $db->insert('r_file', $datas);
                        // END ============================================
                    }
                }
            } else {
                $model = $db->insert("r_diklat", $data);
                if ($model) {
                    if (!empty($data['file_diklat']['base64'])) {
                        $data['reff_type'] = isset($data['reff_type']) ? $data['reff_type'] : 'r_diklat';
                        $data['reff_id']   = isset($model->id) ? $model->id : '';
                        $folder            = "../img/riwayat_file/" . $data['karyawan_id'] . '/';
                        if (!is_dir($folder)) {
                            mkdir($folder, 0777);
                        }
                        $simpan_foto = base64ToFile($data['file_diklat'], $folder);
                        $temp        = explode(".", $simpan_foto["fileName"]);
                        $riwfile     = $db->find("select * from r_file order by id desc");
                        $gid         = (isset($riwfile->id)) ? $riwfile->id + 1 : 1;
                        // $newfilename = $gid . "_" . urlParsing($data['file_ijazah']['filename']) . '.' . end($temp);
                        $newfilename = "r_diklat_" . $gid . "." . end($temp);
                        rename($simpan_foto['filePath'], $folder . $newfilename);
                        $data['file'] = $newfilename;

                        // SIMPAN RIWAYAT FILE ===========================
                        $datas = array(
                            'id'          => $gid,
                            'karyawan_id' => $data['karyawan_id'],
                            'nama'        => $newfilename,
                            'reff_type'   => $data['reff_type'],
                            'reff_id'     => $data['reff_id'],
                        );
                        $create_file = $db->insert('r_file', $datas);
                        // END ============================================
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
 * delete user
 */
$app->get('/r_diklat/delete', function ($request, $response) {
    $data     = $request->getParams();
    $data['type'] = 'r_diklat';
    // print_r($data);die();
    $db = $this->db;
    try {

        $cek = $db->select('*')->from('r_file')->where('reff_id', '=', $data['id'])->andWhere('reff_type', '=', $data['type'])->find();
        $folder            = "../img/riwayat_file/" . $data['karyawan_id'] . '/';
        if (!empty($cek->nama)) {            
            if (!empty($cek->nama)) {
                unlink($folder . $cek->nama);
            }
            $hapus_r_file = $db->delete('r_file', array('reff_id' =>$data['id'], 'reff_type' => $data['type']));
        }else{
            $hapus_r_file = $db->delete('r_file', array('reff_id' =>$data['id'], 'reff_type' => $data['type']));
        }

        $delete = $db->delete('r_diklat', array('id' => $data['id']));
        return successResponse($response, ['data berhasil dihapus']);
    } catch (Exception $e) {
        return unprocessResponse($response, ['data gagal dihapus']);
    }
});

/**
 * Ambil Semua Kota (REGENCIES)
 */
$app->get("/r_diklat/getpelatihan", function ($request, $response) {
    $params = $request->getParams();
    $db = $this->db;
    $db->select("*")
        ->from("m_pelatihan");
    $models = $db->findAll();
    return successResponse($response, $models);
});
/**
 * Ambil Semua Kota (REGENCIES)
 */
$app->get("/r_diklat/penyelenggara_pelatihan", function ($request, $response) {
    $params = $request->getParams();
    $db = $this->db;
    $db->select("*")
        ->from("m_pelatihan")
        ->where("id", '=', $params['id']);
    $models = $db->find();
    return successResponse($response, $models);
});
