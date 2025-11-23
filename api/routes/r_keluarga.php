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
        'hubungan' => 'required',
        'tempat_lahir' => 'required',
        // 'pendidikan' => 'required',
    );

    GUMP::set_field_name("nama", "Nama");
    GUMP::set_field_name("hubungan", "Hubungan");
    GUMP::set_field_name("tempat_lahir", "Tempat Lahir");
    GUMP::set_field_name("pendidikan", "Pendidikan");
    $cek = validate($data, $validasi, $custom);
    return $cek;
}

$app->get('/r_keluarga/index', function ($request, $response) {
    $params = $_REQUEST;
    $db     = $this->db;
    $db->select("r_keluarga.*")
        ->from('r_keluarga')
        ->where('r_keluarga.karyawan_id', '=', $params['id'])
        ->orderBy('id desc');

    $models = $db->findAll();

    // Get list Data
    $listKabupatenkota      = getDataByID($db, 'kar_regencies', 'id');
    foreach ($models as $key => $value) {
        $value->tempat_lahir       = !empty($listKabupatenkota[$value->tempat_lahir]) ? $listKabupatenkota[$value->tempat_lahir] : [];
        $listpendidikan         = ['nama' => $value->pendidikan];
        $value->pendidikan       = !empty($listpendidikan) ? $listpendidikan : [];

        //AKTA ANAK
        $akanak   = $db->select('*')->from('r_file')->where('reff_id', '=', $value->id)->andWhere('reff_type', '=', 'r_keluarga')->find();
        $a = !empty($akanak->nama) ? $akanak->nama : '';
        $value->nama_fileakta = $a;
        $value->filepath_akta = site_url() . '../img/riwayat_file/' . $value->karyawan_id . '/' . $a;
        if (!empty($akanak->nama)) {
            $value->available_file_aknak = '1';
            $value->filepath_aknak = site_url() . '../img/riwayat_file/' . $value->karyawan_id . '/' . $a;
        }
        //END AKTA ANAK

        //AKTA NIKAH
        $aknik   = $db->select('*')->from('r_file')->where('reff_id', '=', $value->id)->andWhere('reff_type', '=', 'r_keluarga_nikah')->find();
        $b = !empty($aknik->nama) ? $aknik->nama : '';
        $value->nama_filenikah = $b;
        $value->filepath_aktanikah = site_url() . '../img/riwayat_file/' . $value->karyawan_id . '/' . $b;
        if (!empty($aknik->nama)) {
            $value->available_file_aknik = '1';
            $value->filepath_aknik = site_url() . '../img/riwayat_file/' . $value->karyawan_id . '/' . $b;
        }
        //END AKTA NIKAH

        //AKTA CERAI
        $akcer   = $db->select('*')->from('r_file')->where('reff_id', '=', $value->id)->andWhere('reff_type', '=', 'r_keluarga_cerai')->find();
        $c = !empty($akcer->nama) ? $akcer->nama : '';
        $value->nama_filecerai = $c;
        $value->filepath_aktacerai = site_url() . '../img/riwayat_file/' . $value->karyawan_id . '/' . $c;
        if (!empty($akcer->nama)) {
            $value->available_file_akcer = '1';
            $value->filepath_akcer = site_url() . '../img/riwayat_file/' . $value->karyawan_id . '/' . $c;
        }
        //END AKTA CERAI
    }
    // echo json_encode($models);die();
    return successResponse($response, $models);
});

/**
 * Save r Keluarga
 */
$app->post("/r_keluarga/save", function ($request, $response) {
    $data     = $request->getParams();
    $db       = $this->db;
    $validasi = validasi($data);
    if ($validasi !== true) {
        return unprocessResponse($response, $validasi);
    }
    try {
        if(!empty($data['file_akta']['filesize']) && $data['file_akta']['filesize'] > 5097152 || !empty($data['file_aktanikah']['filesize']) && $data['file_aktanikah']['filesize'] > 5097152 || !empty($data['file_aktacerai']['filesize']) && $data['file_aktacerai']['filesize'] > 5097152) { //2 MB (size is also in bytes)
            return unprocessResponse($response, ["Gagal Karena Ukuran File melebihi 2 MB"]);
        } else {
            $data['tempat_lahir']   = isset($data['tempat_lahir']['id']) ? $data['tempat_lahir']['id'] : '';
            $data['pendidikan']     = isset($data['pendidikan']['nama']) ? $data['pendidikan']['nama'] : '';
            if (isset($data["id"])) {
                $model = $db->update("r_keluarga", $data, ["id" => $data["id"]]);
                if ($model) {
                    if (!empty($data['file_akta']['base64'])) {
                        $data['reff_type'] = isset($data['reff_type']) ? $data['reff_type'] : 'r_keluarga';
                        $data['reff_id']   = isset($model->id) ? $model->id : '';
                        $folder            = "../img/riwayat_file/" . $data['karyawan_id'] . '/';
                        //hapus file lama
                        $fileLama = $db->select("nama")->from("r_file")
                            ->where("reff_id", "=", $data['id'])
                            ->andWhere("reff_type", "=" , "r_keluarga")->find();

                        if (!empty($fileLama->nama)) {
                            unlink($folder . $fileLama->nama);
                        }

                        //upload file yg baru
                        if (!is_dir($folder)) {
                            mkdir($folder, 0777);
                        }
                        $simpan_foto = base64ToFile($data['file_akta'], $folder);
                        $temp        = explode(".", $simpan_foto["fileName"]);
                        $riwfile     = $db->find("select * from r_file order by id desc");
                        $gid         = (isset($riwfile->id)) ? $riwfile->id + 1 : 1;
                        // $newfilename = $gid . "_" . urlParsing($data['file_ijazah']['filename']) . '.' . end($temp);
                        $newfilename = "r_keluarga_aktalahir_" . $gid . "." . end($temp);
                        rename($simpan_foto['filePath'], $folder . $newfilename);
                        $data['file'] = $newfilename;

                        // SIMPAN RIWAYAT FILE ===========================
                        $datas = array(
                            'id'          => $gid,
                            'karyawan_id' => $data['karyawan_id'],
                            'nama'        => $newfilename,
                            'reff_type'   => "r_keluarga",
                            'reff_id'     => $data['reff_id'],
                        );

                        $delete_file = $db->delete('r_file', array('reff_id' => $data['reff_id'], 'reff_type' => "r_keluarga"));
                        $create_file = $db->insert('r_file', $datas);
                        // END ============================================
                    }
                    if (!empty($data['file_aktanikah']['base64'])) {
                        $data['reff_type'] = isset($data['reff_type']) ? $data['reff_type'] : 'r_keluarga_nikah';
                        $data['reff_id']   = isset($model->id) ? $model->id : '';
                        $folder            = "../img/riwayat_file/" . $data['karyawan_id'] . '/';
                        //hapus file lama
                        $fileLama = $db->select("nama")->from("r_file")
                            ->where("reff_id", "=", $data['id'])
                            ->andWhere("reff_type", "=" , "r_keluarga_nikah")->find();

                        if (!empty($fileLama->nama)) {
                            unlink($folder . $fileLama->nama);
                        }

                        //upload file yg baru
                        if (!is_dir($folder)) {
                            mkdir($folder, 0777);
                        }
                        $simpan_foto = base64ToFile($data['file_aktanikah'], $folder);
                        $temp        = explode(".", $simpan_foto["fileName"]);
                        $riwfile     = $db->find("select * from r_file order by id desc");
                        $gid         = (isset($riwfile->id)) ? $riwfile->id + 1 : 1;
                        // $newfilename = $gid . "_" . urlParsing($data['file_ijazah']['filename']) . '.' . end($temp);
                        $newfilename = "r_keluarga_aktanikah_" . $gid . "." . end($temp);
                        rename($simpan_foto['filePath'], $folder . $newfilename);
                        $data['file'] = $newfilename;

                        // SIMPAN RIWAYAT FILE ===========================
                        $datas = array(
                            'id'          => $gid,
                            'karyawan_id' => $data['karyawan_id'],
                            'nama'        => $newfilename,
                            'reff_type'   => "r_keluarga_nikah",
                            'reff_id'     => $data['reff_id'],
                        );
                        $delete_file = $db->delete('r_file', array('reff_id' => $data['reff_id'], 'reff_type' => "r_keluarga_nikah"));
                        $create_file = $db->insert('r_file', $datas);
                        // END ============================================
                    }
                    if (!empty($data['file_aktacerai']['base64'])) {
                        $data['reff_type'] = isset($data['reff_type']) ? $data['reff_type'] : 'r_keluarga_cerai';
                        $data['reff_id']   = isset($model->id) ? $model->id : '';
                        $folder            = "../img/riwayat_file/" . $data['karyawan_id'] . '/';
                        //hapus file lama
                        $fileLama = $db->select("nama")->from("r_file")
                            ->where("reff_id", "=", $data['id'])
                            ->andWhere("reff_type", "=" , "r_keluarga_cerai")->find();

                        if (!empty($fileLama->nama)) {
                            unlink($folder . $fileLama->nama);
                        }

                        //upload file yg baru
                        if (!is_dir($folder)) {
                            mkdir($folder, 0777);
                        }
                        $simpan_foto = base64ToFile($data['file_aktacerai'], $folder);
                        $temp        = explode(".", $simpan_foto["fileName"]);
                        $riwfile     = $db->find("select * from r_file order by id desc");
                        $gid         = (isset($riwfile->id)) ? $riwfile->id + 1 : 1;
                        // $newfilename = $gid . "_" . urlParsing($data['file_ijazah']['filename']) . '.' . end($temp);
                        $newfilename = "r_keluarga_aktacerai_" . $gid . "." . end($temp);
                        rename($simpan_foto['filePath'], $folder . $newfilename);
                        $data['file'] = $newfilename;

                        // SIMPAN RIWAYAT FILE ===========================
                        $datas = array(
                            'id'          => $gid,
                            'karyawan_id' => $data['karyawan_id'],
                            'nama'        => $newfilename,
                            'reff_type'   => "r_keluarga_cerai",
                            'reff_id'     => $data['reff_id'],
                        );
                        $delete_file = $db->delete('r_file', array('reff_id' => $data['reff_id'], 'reff_type' => "r_keluarga_cerai"));
                        $create_file = $db->insert('r_file', $datas);
                        // END ============================================
                    }
                }
            } else {
                $model = $db->insert("r_keluarga", $data);
                if ($model) {
                    if (!empty($data['file_akta']['base64'])) {
                        $data['reff_type'] = isset($data['reff_type']) ? $data['reff_type'] : 'r_keluarga';
                        $data['reff_id']   = isset($model->id) ? $model->id : '';
                        $folder            = "../img/riwayat_file/" . $data['karyawan_id'] . '/';
                        if (!is_dir($folder)) {
                            mkdir($folder, 0777);
                        }
                        $simpan_foto = base64ToFile($data['file_akta'], $folder);
                        $temp        = explode(".", $simpan_foto["fileName"]);
                        $riwfile     = $db->find("select * from r_file order by id desc");
                        $gid         = (isset($riwfile->id)) ? $riwfile->id + 1 : 1;
                        // $newfilename = $gid . "_" . urlParsing($data['file_ijazah']['filename']) . '.' . end($temp);
                        $newfilename = "r_keluarga_aktalahir_" . $gid . "." . end($temp);
                        rename($simpan_foto['filePath'], $folder . $newfilename);
                        $data['file'] = $newfilename;

                        // SIMPAN RIWAYAT FILE ===========================
                        $datas = array(
                            'id'          => $gid,
                            'karyawan_id' => $data['karyawan_id'],
                            'nama'        => $newfilename,
                            'reff_type'   => "r_keluarga",
                            'reff_id'     => $data['reff_id'],
                        );
                        $create_file = $db->insert('r_file', $datas);
                        // END ============================================
                    }
                    if (!empty($data['file_aktanikah']['base64'])) {
                        $data['reff_type'] = isset($data['reff_type']) ? $data['reff_type'] : 'r_keluarga_nikah';
                        $data['reff_id']   = isset($model->id) ? $model->id : '';
                        $folder            = "../img/riwayat_file/" . $data['karyawan_id'] . '/';
                        if (!is_dir($folder)) {
                            mkdir($folder, 0777);
                        }
                        $simpan_foto = base64ToFile($data['file_aktanikah'], $folder);
                        $temp        = explode(".", $simpan_foto["fileName"]);
                        $riwfile     = $db->find("select * from r_file order by id desc");
                        $gid         = (isset($riwfile->id)) ? $riwfile->id + 1 : 1;
                        // $newfilename = $gid . "_" . urlParsing($data['file_ijazah']['filename']) . '.' . end($temp);
                        $newfilename = "r_keluarga_aktanikah_" . $gid . "." . end($temp);
                        rename($simpan_foto['filePath'], $folder . $newfilename);
                        $data['file'] = $newfilename;

                        // SIMPAN RIWAYAT FILE ===========================
                        $datas = array(
                            'id'          => $gid,
                            'karyawan_id' => $data['karyawan_id'],
                            'nama'        => $newfilename,
                            'reff_type'   => "r_keluarga_nikah",
                            'reff_id'     => $data['reff_id'],
                        );
                        $create_file = $db->insert('r_file', $datas);
                        // END ============================================
                    }
                    if (!empty($data['file_aktacerai']['base64'])) {
                        $data['reff_type'] = isset($data['reff_type']) ? $data['reff_type'] : 'r_keluarga_cerai';
                        $data['reff_id']   = isset($model->id) ? $model->id : '';
                        $folder            = "../img/riwayat_file/" . $data['karyawan_id'] . '/';
                        if (!is_dir($folder)) {
                            mkdir($folder, 0777);
                        }
                        $simpan_foto = base64ToFile($data['file_aktacerai'], $folder);
                        $temp        = explode(".", $simpan_foto["fileName"]);
                        $riwfile     = $db->find("select * from r_file order by id desc");
                        $gid         = (isset($riwfile->id)) ? $riwfile->id + 1 : 1;
                        // $newfilename = $gid . "_" . urlParsing($data['file_ijazah']['filename']) . '.' . end($temp);
                        $newfilename = "r_keluarga_aktacerai_" . $gid . "." . end($temp);
                        rename($simpan_foto['filePath'], $folder . $newfilename);
                        $data['file'] = $newfilename;

                        // SIMPAN RIWAYAT FILE ===========================
                        $datas = array(
                            'id'          => $gid,
                            'karyawan_id' => $data['karyawan_id'],
                            'nama'        => $newfilename,
                            'reff_type'   => "r_keluarga_cerai",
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
$app->get('/r_keluarga/delete', function ($request, $response) {
    $data     = $request->getParams();
    $data['type'] = 'r_keluarga';
    $data['typenikah'] = 'r_keluarga_nikah';
    $data['typecerai'] = 'r_keluarga_cerai';
    // print_r($data);die();
    $db = $this->db;
    try {

        // HAPUS AKTA ANAK
        $cekaknak = $db->select('*')->from('r_file')->where('reff_id', '=', $data['id'])->andWhere('reff_type', '=', $data['type'])->find();
        $folder            = "../img/riwayat_file/" . $data['karyawan_id'] . '/';
        if (!empty($cekaknak->nama)) {            
            if (!empty($cekaknak->nama)) {
                unlink($folder . $cekaknak->nama);
            }
            $hapus_r_file = $db->delete('r_file', array('reff_id' =>$data['id'], 'reff_type' => $data['type']));
        }else{
            $hapus_r_file = $db->delete('r_file', array('reff_id' =>$data['id'], 'reff_type' => $data['type']));
        }

        // HAPUS AKTA NIKAH
        $cekaknik = $db->select('*')->from('r_file')->where('reff_id', '=', $data['id'])->andWhere('reff_type', '=', $data['typenikah'])->find();
        $folder            = "../img/riwayat_file/" . $data['karyawan_id'] . '/';
        if (!empty($cekaknik->nama)) {            
            if (!empty($cekaknik->nama)) {
                unlink($folder . $cekaknik->nama);
            }
            $hapus_r_file = $db->delete('r_file', array('reff_id' =>$data['id'], 'reff_type' => $data['typenikah']));
        }else{
            $hapus_r_file = $db->delete('r_file', array('reff_id' =>$data['id'], 'reff_type' => $data['typenikah']));
        }

        // HAPUS AKTA CERAI
        $cekakcer = $db->select('*')->from('r_file')->where('reff_id', '=', $data['id'])->andWhere('reff_type', '=', $data['typecerai'])->find();
        $folder            = "../img/riwayat_file/" . $data['karyawan_id'] . '/';
        if (!empty($cekakcer->nama)) {            
            if (!empty($cekakcer->nama)) {
                unlink($folder . $cekakcer->nama);
            }
            $hapus_r_file = $db->delete('r_file', array('reff_id' =>$data['id'], 'reff_type' => $data['typecerai']));
        }else{
            $hapus_r_file = $db->delete('r_file', array('reff_id' =>$data['id'], 'reff_type' => $data['typecerai']));
        }


        //DELETE KELUARGA
        $delete = $db->delete('r_keluarga', array('id' => $data['id']));
        return successResponse($response, ['data berhasil dihapus']);
    } catch (Exception $e) {
        return unprocessResponse($response, ['data gagal dihapus']);
    }
});

/**
 * Ambil Semua Kota (REGENCIES)
 */
$app->get("/r_keluarga/tmpLahir", function ($request, $response) {
    $params = $request->getParams();
    $db = $this->db;
    $db->select("*")
        ->from("kar_regencies");
    $models = $db->findAll();
    return successResponse($response, $models);
});

/**
 * Ambil Semua Pendidikan
 */
$app->get("/r_keluarga/get_pendidikan", function ($request, $response) {

    $list = [
        '0'         => [ 'id' => '1', 'nama' => 'SD'],
        '1'         => [ 'id' => '2', 'nama' => 'SLTP'],
        '2'         => [ 'id' => '3', 'nama' => 'SLTA'],
        '3'         => [ 'id' => '4', 'nama' => 'Perguruan Tinggi'],
    ];
    return successResponse($response, $list);
});