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
        'premi_tahunan' => 'required',
        'tgl_aktif_polis' => 'required',
        'tgl_jatuh_tempo_polis' => 'required',
        'no_polis' => 'required',
    );

    GUMP::set_field_name("nama", "Nama");
    GUMP::set_field_name("no_polis", "Nomor Polis");
    GUMP::set_field_name("premi_tahunan", "Premi Tahunan");
    GUMP::set_field_name("tgl_aktif_polis", "Tanggal Aktif Polis");
    GUMP::set_field_name("tgl_jatuh_tempo_polis", "Tanggal Jatuh Tempo Polis");
    $cek = validate($data, $validasi, $custom);
    return $cek;
}

$app->get('/t_asuransi/index', function ($request, $response) {
    $params = $_REQUEST;
    $db     = $this->db;
    $db->select("*")
        ->from('t_asuransi')
        ->where('t_asuransi.karyawan_id', '=', $params['id'])
        ->orderBy('id desc');
    $models = $db->findAll();

    // Get list Data
    foreach ($models as $key => $value) {
        $cekfile   = $db->select('*')->from('r_file')->where('reff_id', '=', $value->id)->andWhere('reff_type', '=', 't_asuransi')->find();
        $a = !empty($cekfile->nama) ? $cekfile->nama : '';
        $value->nama_file = $a;
        $value->filepath_asuransi = site_url() . '../img/riwayat_file/' . $value->karyawan_id . '/' . $a;
        if (!empty($cekfile->nama)) {
            $value->available_file = '1';
            $value->filepath_index = site_url() . '../img/riwayat_file/' . $value->karyawan_id . '/' . $a;
        }
    }
    return successResponse($response, $models);
});

/**
 * Save t Asuransi
 */
$app->post("/t_asuransi/save", function ($request, $response) {
    $data     = $request->getParams();
    $db       = $this->db;
    $validasi = validasi($data);
    if ($validasi !== true) {
        return unprocessResponse($response, $validasi);
    }
    try {
        if(!empty($data['file_asuransi']['filesize']) && $data['file_asuransi']['filesize'] > 5097152) { //2 MB (size is also in bytes)
            return unprocessResponse($response, ["Gagal Karena Ukuran File melebihi 2 MB"]);
        } else {
            if (isset($data["id"])) {
                $model = $db->update("t_asuransi", $data, ["id" => $data["id"]]);
                if ($model) {
                    if (!empty($data['file_asuransi']['base64'])) {
                        $data['reff_type'] = isset($data['reff_type']) ? $data['reff_type'] : 't_asuransi';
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
                        $simpan_foto = base64ToFile($data['file_asuransi'], $folder);
                        $temp        = explode(".", $simpan_foto["fileName"]);
                        $riwfile     = $db->find("select * from r_file order by id desc");
                        $gid         = (isset($riwfile->id)) ? $riwfile->id + 1 : 1;
                        // $newfilename = $gid . "_" . urlParsing($data['file_ijazah']['filename']) . '.' . end($temp);
                        $newfilename = "r_asuransi_" . $gid . "." . end($temp);
                        rename($simpan_foto['filePath'], $folder . $newfilename);
                        $data['file'] = $newfilename;

                        // SIMPAN RIWAYAT FILE ===========================
                        $datas = array(
                            'id'          => $gid,
                            'karyawan_id' => $data['karyawan_id'],
                            'nama'        => $newfilename,
                            'reff_type'   => "t_asuransi",
                            'reff_id'     => $data['reff_id'],
                        );
                        $delete_file = $db->delete('r_file', array('reff_id' => $data['reff_id'], 'reff_type' => "t_asuransi"));
                        $create_file = $db->insert('r_file', $datas);
                        // END ============================================
                    }
                }
            } else {
                $model = $db->insert("t_asuransi", $data);
                if ($model) {
                    if (!empty($data['file_asuransi']['base64'])) {
                        $data['reff_type'] = isset($data['reff_type']) ? $data['reff_type'] : 't_asuransi';
                        $data['reff_id']   = isset($model->id) ? $model->id : '';
                        $folder            = "../img/riwayat_file/" . $data['karyawan_id'] . '/';
                        if (!is_dir($folder)) {
                            mkdir($folder, 0777);
                        }
                        $simpan_foto = base64ToFile($data['file_asuransi'], $folder);
                        $temp        = explode(".", $simpan_foto["fileName"]);
                        $riwfile     = $db->find("select * from r_file order by id desc");
                        $gid         = (isset($riwfile->id)) ? $riwfile->id + 1 : 1;
                        // $newfilename = $gid . "_" . urlParsing($data['file_ijazah']['filename']) . '.' . end($temp);
                        $newfilename = "r_asuransi_" . $gid . "." . end($temp);
                        rename($simpan_foto['filePath'], $folder . $newfilename);
                        $data['file'] = $newfilename;

                        // SIMPAN RIWAYAT FILE ===========================
                        $datas = array(
                            'id'          => $gid,
                            'karyawan_id' => $data['karyawan_id'],
                            'nama'        => $newfilename,
                            'reff_type'   => "t_asuransi",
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
 * delete r asuransi
 */
$app->get('/t_asuransi/delete', function ($request, $response) {
    $data     = $request->getParams();
    $data['type'] = 't_asuransi';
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

        $delete = $db->delete('t_asuransi', array('id' => $data['id']));
        return successResponse($response, ['data berhasil dihapus']);
    } catch (Exception $e) {
        return unprocessResponse($response, ['data gagal dihapus']);
    }
});

/**
 * Ambil Semua Asuransi deleted 0
 */
$app->get("/t_asuransi/get_m_asuransi", function ($request, $response) {
    $params = $request->getParams();
    $db = $this->db;
    $db->select("*")
        ->from("m_asuransi")
        ->where('is_deleted', '=', 0);

    $models = $db->findAll();
    return successResponse($response, $models);
});