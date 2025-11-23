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
        'm_jenjang_id' => 'required',
        'jurusan'      => 'required',
        'asal_sekolah' => 'required',
        'tahun_lulus' => 'required',
    );

    GUMP::set_field_name("m_jenjang_id", "Jenjang Pendidikan");
    GUMP::set_field_name("jurusan", "Jurusan Sekolah");
    GUMP::set_field_name("asal_sekolah", "Asal Sekolah");
    GUMP::set_field_name("tahun_lulus", "Tahun Lulus");
    $cek = validate($data, $validasi, $custom);
    return $cek;
}

$app->get('/r_pendidikan/index', function ($request, $response) {
    $params = $_REQUEST;
    $db     = $this->db;

    $db->select("*")
        ->from('r_pendidikan')
        ->where('r_pendidikan.karyawan_id', '=', $params['id'])
        ->orderBy('id desc');

    $models = $db->findAll();
    
    foreach ($models as $key => $value) {

        $value->tahun_lulus     = date('Y-m-d', strtotime($value->tahun_lulus . '-01-01'));

        $Jenjang = getJenjang($value->m_jenjang_id);
        $listpendidikan         = ['nama' => $Jenjang["nama"],'detail' => $Jenjang["detail"] ];
        $value->m_jenjang_id       = !empty($listpendidikan) ? $listpendidikan : [];

        $hei   = $db->select('*')->from('r_file')->where('reff_id', '=', $value->id)->andWhere('reff_type', '=', 'r_pendidikan')->find();
        $a = !empty($hei->nama) ? $hei->nama : '';
        $value->nama_file = $a;
        $value->filepath_ijazah = site_url() . '../img/riwayat_file/' . $value->karyawan_id . '/' . $a;

        if (!empty($hei->nama)) {
            $value->available_file = '1';
            $value->filepath_index = site_url() . '../img/riwayat_file/' . $value->karyawan_id . '/' . $a;
        }

        
        
    }
    // print_r($a);die();
    return successResponse($response, $models);
});

/**
 * create user
 */
$app->post('/r_pendidikan/create', function ($request, $response) {
    $data = $request->getParams();
    $db   = $this->db;
    $validasi = validasi($data);

    if ($validasi === true) {
        try {
            if(!empty($data['file_ijazah']['filesize']) && $data['file_ijazah']['filesize'] > 5097152) { //2 MB (size is also in bytes)
                return unprocessResponse($response, ["Gagal Karena Ukuran File melebihi 2 MB"]);
            } else { 
                $data['m_jenjang_id'] = $data['m_jenjang_id']['nama'];
                $data['tahun_lulus'] = date('Y', strtotime($data['tahun_lulus']));
                $model               = $db->insert("r_pendidikan", $data);

                if ($model) {
                    if (!empty($data['file_ijazah']['base64'])) {
                        $data['reff_type'] = isset($data['reff_type']) ? $data['reff_type'] : 'r_pendidikan';
                        $data['reff_id']   = isset($model->id) ? $model->id : '';
                        $folder            = "../img/riwayat_file/" . $data['karyawan_id'] . '/';
                        if (!is_dir($folder)) {
                            mkdir($folder, 0777);
                        }
                        $simpan_foto = base64ToFile($data['file_ijazah'], $folder);
                        $temp        = explode(".", $simpan_foto["fileName"]);
                        $riwfile     = $db->find("select * from r_file order by id desc");
                        $gid         = (isset($riwfile->id)) ? $riwfile->id + 1 : 1;
                        // $newfilename = $gid . "_" . urlParsing($data['file_ijazah']['filename']) . '.' . end($temp);
                        $newfilename = "r_pendidikan_" . $gid . "." . end($temp);
                        rename($simpan_foto['filePath'], $folder . $newfilename);
                        $data['file'] = $newfilename;

                        // SIMPAN RIWAYAT FILE ===========================
                        $datas = array(
                            'id'          => $gid,
                            'karyawan_id' => $data['karyawan_id'],
                            'nama'        => $newfilename,
                            'reff_type'   => "r_pendidikan",
                            'reff_id'     => $data['reff_id'],
                        );
                        $create_file = $db->insert('r_file', $datas);
                        // END ============================================
                    }                
                } 
            }    
            return successResponse($response, $model);       
        } catch (Exception $e) {
            return unprocessResponse($response, ['data gagal disimpan']);
        }
    }
    return unprocessResponse($response, $validasi);
});

/**
 * update user
 */
$app->post('/r_pendidikan/update', function ($request, $response) {
    $data     = $request->getParams();
    $db       = $this->db;
    $validasi = validasi($data);

    if ($validasi === true) {
        try {
            if(!empty($data['file_ijazah']['filesize']) && $data['file_ijazah']['filesize'] > 5097152) { //2 MB (size is also in bytes)
                return unprocessResponse($response, ["Gagal Karena Ukuran File melebihi 2 MB"]);
            } else {
                $data['m_jenjang_id'] = $data['m_jenjang_id']['nama'];
                $data['tahun_lulus'] = date('Y', strtotime($data['tahun_lulus']));
                $model               = $db->update("r_pendidikan", $data, array('id' => $data['id']));

                if ($model) {
                    if (!empty($data['file_ijazah']['base64'])) {
                        $data['reff_type'] = isset($data['reff_type']) ? $data['reff_type'] : 'r_pendidikan';
                        $data['reff_id']   = isset($model->id) ? $model->id : '';
                        $folder            = "../img/riwayat_file/" . $data['karyawan_id'] . '/';
                        //hapus file lama
                        $fileLama = $db->select("nama")->from("r_file")
                            ->where("reff_id", "=", $data['id'])
                            ->andWhere("reff_type", "=" , "r_pendidikan")->find();

                        if (!empty($fileLama->nama)) {
                            unlink($folder . $fileLama->nama);
                        }
                        if (!is_dir($folder)) {
                            mkdir($folder, 0777);
                        }
                        $simpan_foto = base64ToFile($data['file_ijazah'], $folder);
                        $temp        = explode(".", $simpan_foto["fileName"]);
                        $riwfile     = $db->find("select * from r_file order by id desc");
                        $gid         = (isset($riwfile->id)) ? $riwfile->id + 1 : 1;
                        // $newfilename = $gid . "_" . urlParsing($data['file_ijazah']['filename']) . '.' . end($temp);
                        $newfilename = "r_pendidikan_" . $gid . "." . end($temp);
                        rename($simpan_foto['filePath'], $folder . $newfilename);
                        $data['file'] = $newfilename;

                        // SIMPAN RIWAYAT FILE ===========================
                        $datas = array(
                            'id'          => $gid,
                            'karyawan_id' => $data['karyawan_id'],
                            'nama'        => $newfilename,
                            'reff_type'   => "r_pendidikan",
                            'reff_id'     => $data['reff_id'],
                        );

                        $delete_file = $db->delete('r_file', array('reff_id' => $data['reff_id'], 'reff_type' => "r_pendidikan"));
                        $create_file = $db->insert('r_file', $datas);
                        // END ============================================
                    }
                }
            }
            return successResponse($response, $model);
        } catch (Exception $e) {
            return unprocessResponse($response, ['data gagal disimpan']);
        }
    }
    return unprocessResponse($response, $validasi);
});

/**
 * delete user
 */
$app->get('/r_pendidikan/delete', function ($request, $response) {
    $data     = $request->getParams();
    $data['type'] = 'r_pendidikan';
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
        
        $delete = $db->delete('r_pendidikan', array('id' => $data['id']));
        return successResponse($response, ['data berhasil dihapus']);
    } catch (Exception $e) {
        return unprocessResponse($response, ['data gagal dihapus']);
    }
});

$app->get('/r_pendidikan/get_jenjang', function ($request, $response) {
    $db    = $this->db;
    $model = getJenjang();
    return successResponse($response, $model);
});
