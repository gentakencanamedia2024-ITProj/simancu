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
        'm_hukuman_id' => 'required',
        'tingkat' => 'required',
        'tanggal_sk' => 'required',
    );

    GUMP::set_field_name("m_hukuman_id", "Jenis Hukuman");
    GUMP::set_field_name("tingkat", "Tingkat Hukuman");
    GUMP::set_field_name("tanggal_sk", "Tanggal SK");
    GUMP::set_field_name("masa_berlaku", "Masa Berlaku");
    $cek = validate($data, $validasi, $custom);
    return $cek;
}

$app->get('/r_hukuman/index', function ($request, $response) {
    $params = $_REQUEST;
    $db     = $this->db;
    $db->select("*")
        ->from('r_hukuman')
        ->where('r_hukuman.karyawan_id', '=', $params['id'])
        ->orderBy('id desc');

    $models = $db->findAll();

    // Get list Data
    // $listPelatihan      = getDataByID($db, 'm_pelatihan', 'id');
    foreach ($models as $key => $value) {
        // $value->m_pelatihan_id       = !empty($listPelatihan[$value->m_pelatihan_id]) ? $listPelatihan[$value->m_pelatihan_id] : [];
        $hei   = $db->select('*')->from('r_file')->where('reff_id', '=', $value->id)->andWhere('reff_type', '=', 'r_hukuman')->find();
        $a = !empty($hei->nama) ? $hei->nama : '';
        $value->nama_file = $a;
        $value->filepath_hukuman = site_url() . '../img/riwayat_file/' . $value->karyawan_id . '/' . $a;
        if (!empty($hei->nama)) {
            $value->available_file = '1';
            $value->filepath_index = site_url() . '../img/riwayat_file/' . $value->karyawan_id . '/' . $a;
        }
    }
    return successResponse($response, $models);
});

/**
 * Save r Hukuman
 */
$app->post("/r_hukuman/save", function ($request, $response) {
    $data     = $request->getParams();
    $db       = $this->db;
    $validasi = validasi($data);
    if ($validasi !== true) {
        return unprocessResponse($response, $validasi);
    }
    try {
        if(!empty($data['file_hukuman']['filesize']) && $data['file_hukuman']['filesize'] > 5097152) { //2 MB (size is also in bytes)
            return unprocessResponse($response, ["Gagal Karena Ukuran File melebihi 2 MB"]);
        } else {
            $data['tanggal_mulai'] = $data['masa_berlaku']['startDate'];
            $data['tanggal_selesai'] = $data['masa_berlaku']['endDate'];
            // print_r($data);die();
            if (isset($data["id"])) {
                $model = $db->update("r_hukuman", $data, ["id" => $data["id"]]);
                if ($model) {
                    if (!empty($data['file_hukuman']['base64'])) {
                        $data['reff_type'] = isset($data['reff_type']) ? $data['reff_type'] : 'r_hukuman';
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
                        $simpan_foto = base64ToFile($data['file_hukuman'], $folder);
                        $temp        = explode(".", $simpan_foto["fileName"]);
                        $riwfile     = $db->find("select * from r_file order by id desc");
                        $gid         = (isset($riwfile->id)) ? $riwfile->id + 1 : 1;
                        // $newfilename = $gid . "_" . urlParsing($data['file_ijazah']['filename']) . '.' . end($temp);
                        $newfilename = "r_hukuman_" . $gid . "." . end($temp);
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
                $model = $db->insert("r_hukuman", $data);
                if ($model) {
                    if (!empty($data['file_hukuman']['base64'])) {
                        $data['reff_type'] = isset($data['reff_type']) ? $data['reff_type'] : 'r_hukuman';
                        $data['reff_id']   = isset($model->id) ? $model->id : '';
                        $folder            = "../img/riwayat_file/" . $data['karyawan_id'] . '/';
                        if (!is_dir($folder)) {
                            mkdir($folder, 0777);
                        }
                        $simpan_foto = base64ToFile($data['file_hukuman'], $folder);
                        $temp        = explode(".", $simpan_foto["fileName"]);
                        $riwfile     = $db->find("select * from r_file order by id desc");
                        $gid         = (isset($riwfile->id)) ? $riwfile->id + 1 : 1;
                        // $newfilename = $gid . "_" . urlParsing($data['file_ijazah']['filename']) . '.' . end($temp);
                        $newfilename = "r_hukuman_" . $gid . "." . end($temp);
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
$app->get('/r_hukuman/delete', function ($request, $response) {
    $data     = $request->getParams();
    $data['type'] = 'r_hukuman';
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

        $delete = $db->delete('r_hukuman', array('id' => $data['id']));
        return successResponse($response, ['data berhasil dihapus']);
    } catch (Exception $e) {
        return unprocessResponse($response, ['data gagal dihapus']);
    }
});
