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
        'nip'                   => 'required',
        'nik'                   => 'required',
        'nama'                  => 'required',
        'jenkel'                => 'required',
        'username'              => 'required',
        'password'              => 'required',
        'm_status_nikah'        => 'required',
        'no_handphone'          => 'required',
        'email'                 => 'valid_email',
    );

    GUMP::set_field_name("nip", "NIP");
    GUMP::set_field_name("nik", "NIK");

    GUMP::set_field_name("nama", "Nama");
    GUMP::set_field_name("jenkel", "Jenis Kelamin");
    GUMP::set_field_name("username", "Username");
    GUMP::set_field_name("password", "Password");
    GUMP::set_field_name("m_status_nikah", "Status Nikah");
    GUMP::set_field_name("no_telepon", "Nomor Handphone");
    GUMP::set_field_name("email", "Email");

    $cek = validate($data, $validasi, $custom);
    return $cek;
}

function validasi2($data, $custom = array())
{
    $validasi = array(
        'nip'                   => 'required',
        'nik'                   => 'required',
        'nama'                  => 'required',
        'jenkel'                => 'required',
        'username'              => 'required',
        'password'              => 'required',
        'm_status_nikah'        => 'required',
        'no_handphone'          => 'required',
        'email'                 => 'valid_email',
        'alamat_ktp'            => 'required',
        'provinsi_ktp_id'       => 'required',
        'kabupatenkota_ktp_id'  => 'required',
        'kecamatan_ktp_id'      => 'required',
        'kode_pos_ktp'          => 'required',
        'alamat_domisili'       => 'required',
        'provinsi_domisili_id'  => 'required',
        'kabupatenkota_domisili_id'   => 'required',
        'kecamatan_domisili_id'       => 'required',
        'kode_pos_domisili'           => 'required',
    );

    GUMP::set_field_name("nip", "NIP");
    GUMP::set_field_name("nik", "NIK");
    GUMP::set_field_name("nama", "Nama");
    GUMP::set_field_name("jenkel", "Jenis Kelamin");
    GUMP::set_field_name("username", "Username");
    GUMP::set_field_name("password", "Password");
    GUMP::set_field_name("m_status_nikah", "Status Nikah");
    GUMP::set_field_name("no_telepon", "Nomor Handphone");
    GUMP::set_field_name("alamat_ktp", "Alamat Provinsi KTP");
    GUMP::set_field_name("kabupatenkota_ktp_id", "Kabupaten / Kota KTP");
    GUMP::set_field_name("kecamatan_ktp_id", "Kecamatan KTP");
    GUMP::set_field_name("kode_pos_ktp", "Kode Pos KTP");
    GUMP::set_field_name("alamat_domisili", "Alamat Domisili");
    GUMP::set_field_name("provinsi_domisili_id", "Provinsi Domisili");
    GUMP::set_field_name("kabupatenkota_domisili_id", "Kabupaten / Kota Domisili");
    GUMP::set_field_name("kecamatan_domisili_id", "Kecamatan Domisili");
    GUMP::set_field_name("kode_pos_domisili", "Kode Pos Domisili");

    $cek = validate($data, $validasi, $custom);
    return $cek;
}

function cek_unik($nm_kolom, $v_where, $id = null)
{
    $db = new Cahkampung\Landadb(config('DB')['db']);
    $db->select($nm_kolom)
    ->from('karyawan')
    // ->where('status', '!=', 'Tidak Aktif')
    ->where($nm_kolom, '=', $v_where);
    if (!empty($id)) {
        $db->andWhere('id', '!=', $id);
    }
    $cekUnik = $db->find();
    return $cekUnik;
}


/**
 * Ambil semua karyawan
 */
$app->get("/m_karyawan/index", function ($request, $response) {
    $params = $request->getParams();
    $db     = $this->db;
    $db->select("karyawan.*, karyawan.status as status_aktif, karyawan.nama as nama_karyawan, r_jabatan.id as rjabatanid, m_so.nama as nama_subbagian, m_jabatan.nama as nama_jabatan")
    ->from("karyawan")
    ->join("left join", "r_jabatan", "r_jabatan.id = karyawan.r_jabatan_id")
    ->join("left join", "m_so", "m_so.id = r_jabatan.m_so_id")
    ->join("left join", "m_jabatan", "m_jabatan.id = r_jabatan.m_jabatan_id");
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

    if (isset($_SESSION['user']['id']) && !empty($_SESSION['user']['id']) && $_SESSION['user']['type'] == 'karyawan') {
        $db->where("karyawan.id", "=", $_SESSION['user']['id']);
    }
    $models    = $db->findAll();
    $totalItem = $db->count();
    
    // Get list Data
    $listAkses              = getDataByID($db, 'm_roles', 'id');
    $listProvinsi           = getDataByID($db, 'kar_provinces', 'id');
    $listKabupatenkota      = getDataByID($db, 'kar_regencies', 'id');
    $listKecamatan          = getDataByID($db, 'kar_districts', 'id');

    foreach ($models as $key => $value) {
        $listptkp        = ['nama' => $value->ptkp];
        $value->ptkp       = !empty($listptkp) ? $listptkp : [];
        // $value->tempat_lahir_id       = !empty($listKabupatenkota[$value->tempat_lahir_id]) ? $listKabupatenkota[$value->tempat_lahir_id] : [];
        $value->akses_login           = !empty($listAkses[$value->akses_login]) ? $listAkses[$value->akses_login] : [];
        $value->provinsi_ktp_id       = !empty($listProvinsi[$value->provinsi_ktp_id]) ? $listProvinsi[$value->provinsi_ktp_id] : [];
        $value->kabupatenkota_ktp_id      = !empty($listKabupatenkota[$value->kabupatenkota_ktp_id]) ? $listKabupatenkota[$value->kabupatenkota_ktp_id] : [];
        $value->kecamatan_ktp_id           = !empty($listKecamatan[$value->kecamatan_ktp_id]) ? $listKecamatan[$value->kecamatan_ktp_id] : [];
        $value->provinsi_domisili_id       = !empty($listProvinsi[$value->provinsi_domisili_id]) ? $listProvinsi[$value->provinsi_domisili_id] : [];
        $value->kabupatenkota_domisili_id      = !empty($listKabupatenkota[$value->kabupatenkota_domisili_id]) ? $listKabupatenkota[$value->kabupatenkota_domisili_id] : [];
        $value->kecamatan_domisili_id           = !empty($listKecamatan[$value->kecamatan_domisili_id]) ? $listKecamatan[$value->kecamatan_domisili_id] : [];
    }
    return successResponse($response, ["list" => $models, "totalItems" => $totalItem]);
});
/**
 * Save karyawan
 */
$app->post("/m_karyawan/save", function ($request, $response) {
    $data     = $request->getParams();
    $db       = $this->db;
    if ($data['kewarganegaraan'] == 'WNI') {
        $validasi2  = validasi2($data);
        if ($validasi2 !== true) {
            return unprocessResponse($response, $validasi2);
        }
    }else {
        $validasi = validasi($data);
        if ($validasi !== true) {
            return unprocessResponse($response, $validasi);
        }
    }
    try {

        $data['tgl_mulai_kerja']            = !empty($data['tgl_mulai_kerja']) ? Date('Y-m-d', strtotime($data['tgl_mulai_kerja'])) : null;
        $data['tgl_lahir']                  = !empty($data['tgl_lahir']) ? Date('Y-m-d', strtotime($data['tgl_lahir'])) : null;
        // $data['tempat_lahir_id']            = !empty($data['tempat_lahir_id']['id']) ? $data['tempat_lahir_id']['id'] : null;
        $data['akses_login']                = !empty($data['akses_login']['id']) ? $data['akses_login']['id'] : null;
        $data['provinsi_ktp_id']            = !empty($data['provinsi_ktp_id']['id']) ? $data['provinsi_ktp_id']['id'] : null;
        $data['kabupatenkota_ktp_id']       = !empty($data['kabupatenkota_ktp_id']['id']) ? $data['kabupatenkota_ktp_id']['id'] : null;
        $data['kecamatan_ktp_id']           = !empty($data['kecamatan_ktp_id']['id']) ? $data['kecamatan_ktp_id']['id'] : null;
        $data['provinsi_domisili_id']       = !empty($data['provinsi_domisili_id']['id']) ? $data['provinsi_domisili_id']['id'] : null;
        $data['kabupatenkota_domisili_id']  = !empty($data['kabupatenkota_domisili_id']['id']) ? $data['kabupatenkota_domisili_id']['id'] : null;
        $data['kecamatan_domisili_id']      = !empty($data['kecamatan_domisili_id']['id']) ? $data['kecamatan_domisili_id']['id'] : null;
        $data['ptkp']                       = !empty($data['ptkp']['nama']) ? $data['ptkp']['nama'] : null;

        if (isset($data['nip'])) {
            $id = !empty($data['id']) ? $data['id'] : null;
            $cekNip = cek_unik('nip', $data['nip'], $id);
            if (!empty($cekNip)) {
                return unprocessResponse($response, ['NIP Telah Digunakan']);
            }
        }
        if (isset($data['nik'])) {
            $id = !empty($data['id']) ? $data['id'] : null;
            $ceknik = cek_unik('nik', $data['nik'], $id);
            if (!empty($ceknik)) {
                return unprocessResponse($response, ['NIK Telah Digunakan']);
            }
        }
        if (isset($data['username'])) {
            $id = !empty($data['id']) ? $data['id'] : null;
            $cekusername = cek_unik('username', $data['username'], $id);
            if (!empty($cekusername)) {
                return unprocessResponse($response, ['Username Telah Digunakan']);
            }
        }
        if (isset($data["id"])) {
            // Gantikan Foto Lama
            if (empty($data['file_foto']['base64'])) {
                unset($data['foto']);
            } else {
                $folder = '../img/karyawan_pasfoto/' . $data['id'] . '/';
                //hapus foto lama
                $fotoLama = $db->select("foto")->from("karyawan")
                ->where("id", "=", $data['id'])->find();

                if (!empty($fotoLama->foto)) {
                    unlink($folder . $fotoLama->foto);
                }

                //upload file foto yg baru
                if (!is_dir($folder)) {
                    mkdir($folder, 0777);
                }

                $simpan_foto = base64ToFile($data['file_foto'], $folder);
                $temp        = explode(".", $simpan_foto["fileName"]);
                $newfilename = 'pasfoto-' . 'karyawan-' . $data['nip'] . '.' . end($temp);
                rename($simpan_foto['filePath'], $folder . $newfilename);

                $data['foto'] = $newfilename;
            }
            // End of Gantikan Foto Lama
            $model = $db->update("karyawan", $data, ["id" => $data["id"]]);
        } else {
            $model = $db->insert("karyawan", $data);
            // Upload Foto Baru
            if (!empty($data['file_foto']['base64'])) {
                $folder = '../img/karyawan_pasfoto/' . $model->id . '/';
                if (!is_dir($folder)) {
                    mkdir($folder, 0777);
                }
                $simpan_foto = base64ToFile($data['file_foto'], $folder);
                $temp        = explode(".", $simpan_foto["fileName"]);
                $newfilename = 'pasfoto-' . 'karyawan-' . $data['nip'] . '.' . end($temp);
                rename($simpan_foto['filePath'], $folder . $newfilename);

                $data['foto'] = $newfilename;
            }
            $data['idnya'] = $model->id;
            $model = $db->update("karyawan", $data, ["id" => $data["idnya"]]);
            // End of Upload Foto Baru
        }
        return successResponse($response, $model);
    } catch (Exception $e) {
        return unprocessResponse($response, ["terjadi masalah pada server"]);
    }
});
/**
 * Save status karyawan
 */
$app->post("/m_karyawan/saveStatus", function ($request, $response) {
    $data     = $request->getParams();
    $db       = $this->db;
    // $validasi = validasi($data);
    // if ($validasi !== true) {
    //     return unprocessResponse($response, $validasi);
    // }
    try {
        $data['tgl_mulai_kerja']            = !empty($data['tgl_mulai_kerja']) ? Date('Y-m-d', strtotime($data['tgl_mulai_kerja'])) : null;
        $data['tgl_lahir']                  = !empty($data['tgl_lahir']) ? Date('Y-m-d', strtotime($data['tgl_lahir'])) : null;
        // $data['tempat_lahir_id']            = !empty($data['tempat_lahir_id']['id']) ? $data['tempat_lahir_id']['id'] : null;
        $data['akses_login']                = !empty($data['akses_login']['id']) ? $data['akses_login']['id'] : null;
        $data['provinsi_ktp_id']            = !empty($data['provinsi_ktp_id']['id']) ? $data['provinsi_ktp_id']['id'] : null;
        $data['kabupatenkota_ktp_id']       = !empty($data['kabupatenkota_ktp_id']['id']) ? $data['kabupatenkota_ktp_id']['id'] : null;
        $data['kecamatan_ktp_id']           = !empty($data['kecamatan_ktp_id']['id']) ? $data['kecamatan_ktp_id']['id'] : null;
        $data['provinsi_domisili_id']       = !empty($data['provinsi_domisili_id']['id']) ? $data['provinsi_domisili_id']['id'] : null;
        $data['kabupatenkota_domisili_id']  = !empty($data['kabupatenkota_domisili_id']['id']) ? $data['kabupatenkota_domisili_id']['id'] : null;
        $data['kecamatan_domisili_id']      = !empty($data['kecamatan_domisili_id']['id']) ? $data['kecamatan_domisili_id']['id'] : null;
        $data['ptkp']                       = !empty($data['ptkp']['nama']) ? $data['ptkp']['nama'] : null;

        $model = $db->update("karyawan", $data, ["id" => $data["id"]]);
        return successResponse($response, $model);
    } catch (Exception $e) {
        return unprocessResponse($response, ["terjadi masalah pada server"]);
    }
});

/**
 * Hapus Karyawan
 */
$app->post("/m_karyawan/delete", function ($request, $response) {
    $data = $request->getParams();
    $db = $this->db;
    try {
        $folder = '../img/karyawan_pasfoto/' . $data['id'] . '/';
        //hapus foto
        $fotoLama = $db->select("foto")->from("karyawan")
        ->where("id", "=", $data['id'])->find();

        if (!empty($fotoLama->foto)) {
            unlink($folder . $fotoLama->foto);
        }
        
        $models = $db->delete("r_file", ["karyawan_id" => $data["id"]]);
        $models = $db->delete("r_pendidikan", ["karyawan_id" => $data["id"]]);
        $model = $db->delete("karyawan", ["id" => $data["id"]]);
        return successResponse($response, $model);
    } catch (Exception $e) {
        return unprocessResponse($response, ["terjadi masalah pada server"]);
    }
    return unprocessResponse($response, $validasi);
});

/**
 * Ambil Semua Kota (REGENCIES)
 */
$app->get("/m_karyawan/listTTL", function ($request, $response) {
    $params = $request->getParams();
    $db = $this->db;
    $db->select("*")
    ->from("kar_regencies");
    $models = $db->findAll();
    return successResponse($response, $models);
});

/**
 * Ambil Semua Akes Login
 */
$app->get("/m_karyawan/listaksesLogin", function ($request, $response) {
    $params = $request->getParams();
    $db = $this->db;
    $db->select("*")
    ->from("m_roles")
    ->where("is_deleted", "=", 0);
    $models = $db->findAll();
    return successResponse($response, $models);
});

/**
 * Ambil Semua Provinsi
 */
$app->get("/m_karyawan/listProvinsi", function ($request, $response) {
    $params = $request->getParams();
    $db = $this->db;
    $db->select("*")
    ->from("kar_provinces");
    $models = $db->findAll();
    return successResponse($response, $models);
});

/**
 * Ambil Kabupaten/Kota berdasarkan Provinsi
 */
$app->get("/m_karyawan/listKab", function ($request, $response) {
    $params = $request->getParams();
    $db = $this->db;
    $db->select("*")
    ->from("kar_regencies")
    ->where("province_id", '=', $params['id']);
    $models = $db->findAll();
    return successResponse($response, $models);
});

/**
 * Ambil Kecamatan Berdasarkan Kabupaten/Kota berdasarkan Provinsi
 */
$app->get("/m_karyawan/listKec", function ($request, $response) {
    $params = $request->getParams();
    $db = $this->db;
    $db->select("*")
    ->from("kar_districts")
    ->where("regency_id", '=', $params['id']);
    $models = $db->findAll();
    return successResponse($response, $models);
});


/**
 * Cek Kode
 */
$app->post('/m_karyawan/cek_kode_unik', function ($request, $response) {
    $db     = $this->db;
    $data = $request->getParams();
    if (isset($data['nip'])) {
        $id = !empty($data['id']) ? $data['id'] : null;
        $cekNip = cek_unik('nip', $data['nip'], $id);
        if (!empty($cekNip)) {
            return unprocessResponse($response, ['NIP Telah Digunakan']);
        }
    }
    if (isset($data['nik'])) {
        $id = !empty($data['id']) ? $data['id'] : null;
        $ceknik = cek_unik('nik', $data['nik'], $id);
        if (!empty($ceknik)) {
            return unprocessResponse($response, ['NIK Telah Digunakan']);
        }
    }
    if (isset($data['username'])) {
        $id = !empty($data['id']) ? $data['id'] : null;
        $cekusername = cek_unik('username', $data['username']);
        if (!empty($cekusername)) {
            return unprocessResponse($response, ['Username Telah Digunakan']);
        }
    }
    return successResponse($response, $data);
});
/**
 * Ambil Karyawan Jika Punya riwayat
 */
$app->get("/m_karyawan/ceklistKaryawan", function ($request, $response) {
    $params = $request->getParams();
    $db = $this->db;
    $db->select("r_jabatan.*, karyawan.nama as nama_karyawan")
        ->from("r_jabatan")
        ->join("left join", "karyawan", "r_jabatan.karyawan_id = karyawan.id")
        ->where("r_jabatan.id", '=', $params['id'])
        ->limit(1)
        ->orderBy('id DESC');
    $models = $db->findAll();
    foreach ($models as $key => $value) {
        $value->r_jabatan_id = $db->find('select * from m_jabatan where id = '.$value->m_jabatan_id);
    }
    try {
        if (!empty($models)) {
            $datanya = $models[0];
            return successResponse($response, $datanya);
        }else {
            return unprocessResponse($response, ["tidak ada riwayat"]);
        }
    } catch (Exception $e) {
        return unprocessResponse($response, ["terjadi kesalahan"]);
    }   
    
});

/**
 * Ambil Karyawan PTKP
 */
$app->get("/m_karyawan/ptkp", function ($request, $response) {

    $list = [
        '0'         => [ 'nama' => 'TK/0'],
        '1'         => [ 'nama' => 'TK/1'],
        '2'         => [ 'nama' => 'TK/2'],
        '3'         => [ 'nama' => 'TK/3'],
        '4'         => [ 'nama' => 'K/0'],
        '5'         => [ 'nama' => 'K/1'],
        '6'         => [ 'nama' => 'K/2'],
        '7'         => [ 'nama' => 'K/3'],
        '8'         => [ 'nama' => 'K/I/0'],
        '9'         => [ 'nama' => 'K/I/1'],
        '10'        => [ 'nama' => 'K/I/2'],
        '11'        => [ 'nama' => 'K/I/3'],
    ];
    return successResponse($response, $list);
});

$app->get('/m_karyawan/datakaryawan', function ($request, $response) {
    $params = $request->getParams();
    $db     = $this->db;

    //Data Riwayat Karyawan
    $rdatadiri = $db->select('tgl_lahir, tgl_mulai_kerja')
        ->from('karyawan')
        ->where('karyawan.id', '=', $params['form']['id'])
        ->find();
    //Riwayat Pendidikan
    $rkeluarga = $db->select("r_keluarga.nik, r_keluarga.nama,r_keluarga.jenkel, r_keluarga.hubungan,r_keluarga.tanggal_lahir")
        ->from('r_keluarga')
        ->where('r_keluarga.karyawan_id', '=', $params['form']['id'])
        ->orderBy('id desc')
        ->findAll();

    foreach ($rkeluarga as $key => $value) {
        $tgl_lahir = strtotime($value->tanggal_lahir);
        $value->tanggal_lahir = date('d F Y', $tgl_lahir);
    }

    $rpendidikan =  $db->select("r_pendidikan.no_ijazah,r_pendidikan.m_jenjang_id,r_pendidikan.detail_jenjang,r_pendidikan.asal_sekolah, r_pendidikan.tahun_lulus")
        ->from('r_pendidikan')
        ->where('r_pendidikan.karyawan_id', '=', $params['form']['id'])
        ->orderBy('id desc')
        ->findAll();

    $rjabatan = $db->select("karyawan.nama as nama_karyawan, m_so.nama as nama_so, m_jabatan.nama as nama_jabatan,r_jabatan.tgl_mulai, r_jabatan.status_karyawan")
        ->from("r_jabatan")
        ->join("left join", "karyawan", "karyawan.id = r_jabatan.karyawan_id")
        ->join("left join", "m_so", "m_so.id = r_jabatan.m_so_id")
        ->join("left join", "m_jabatan", "m_jabatan.id = r_jabatan.m_jabatan_id")
        ->where("r_jabatan.karyawan_id", '=' , $params['form']['id'])
        ->andWhere('r_jabatan.status', '=', 'SK')
        ->findAll();

    foreach ($rjabatan as $key => $value) {
        $tgl_mulai = strtotime($value->tgl_mulai);
        $value->tgl_mulai = date('d F Y', $tgl_mulai);
    }

    $rpelatihan = $db->select("r_diklat.nama, r_diklat.penyelenggara, r_diklat.tanggal_diklat, r_diklat.tanggal_selesai_diklat")
        ->from('r_diklat')
        ->where('r_diklat.karyawan_id', '=', $params['form']['id'])
        ->orderBy('id desc')
        ->findAll();
    foreach ($rpelatihan as $key => $value) {
        $tanggal_diklat = strtotime($value->tanggal_diklat);
        $tanggal_selesai_diklat = strtotime($value->tanggal_selesai_diklat);
        $value->tanggal_diklat = date('d F Y', $tanggal_diklat);
        $value->tanggal_selesai_diklat = date('d F Y', $tanggal_selesai_diklat);
    }

    $rasuransi = $db->select("nama,nama_produk,nama_agen, premi_tahunan,no_polis,tgl_aktif_polis,tgl_jatuh_tempo_polis")
        ->from('t_asuransi')
        ->where('t_asuransi.karyawan_id', '=', $params['form']['id'])
        ->orderBy('id desc')
        ->findAll();
    foreach ($rasuransi as $key => $value) {
        $aktif_polis = strtotime($value->tgl_aktif_polis);
        $jatuh_tempo = strtotime($value->tgl_jatuh_tempo_polis);
        $value->tgl_aktif_polis = date('d F Y', $aktif_polis);
        $value->tgl_jatuh_tempo_polis = date('d F Y', $jatuh_tempo);
    }

    $rhukuman = $db->select("m_hukuman_id, tingkat, tanggal_sk, tanggal_mulai, tanggal_selesai")
        ->from('r_hukuman')
        ->where('r_hukuman.karyawan_id', '=', $params['form']['id'])
        ->orderBy('id desc')
        ->findAll();
    foreach ($rhukuman as $key => $value) {
        $tanggal_mulai = strtotime($value->tanggal_mulai);
        $tanggal_selesai = strtotime($value->tanggal_selesai);
        $value->tanggal_mulai = date('d F Y', $tanggal_mulai);
        $value->tanggal_selesai = date('d F Y', $tanggal_selesai);
    }

    $rpenghargaan = $db->select("no_register, nama_penghargaan, tanggal_pemberian, keterangan")
        ->from('r_penghargaan')
        ->where('r_penghargaan.karyawan_id', '=', $params['form']['id'])
        ->orderBy('id desc')
        ->findAll();
    foreach ($rpenghargaan as $key => $value) {
        $tanggal_pemberian = strtotime($value->tanggal_pemberian);
        $value->tanggal_pemberian = date('d F Y', $tanggal_pemberian);
    }

    $performakerja = $db->select("karyawan.nama as nama_karyawan, t_renca_kerja.id, t_renca_kerja.tgl_periode_awal as periode_awal, t_renca_kerja.tgl_periode_akhir as periode_akhir, m_jabatan.nama as nama_jabatan, t_rencana_kerja_det.total,SUM(t_rencana_kerja_det.total) as grandtotal, m_so.nama as nama_subbagian")
        ->from('t_renca_kerja')
        ->join("left join", "t_rencana_kerja_det", "t_renca_kerja.id = t_rencana_kerja_det.rencana_kerja_id")
        ->join("left join", "m_jabatan", "m_jabatan.id = t_renca_kerja.jabatan_id")
        ->join("left join", "m_so", "m_so.id = t_renca_kerja.m_so_id")
        ->join("left join", "karyawan", "karyawan.id = t_renca_kerja.karyawan_id")
        ->where('t_renca_kerja.karyawan_id', '=', $params['form']['id'])
        ->orderBy('t_renca_kerja.id desc')
        ->groupBy("t_renca_kerja.id")
        ->findAll();
    foreach ($performakerja as $key => $value) {
        $periode_awal = strtotime($value->periode_awal);
        $periode_akhir = strtotime($value->periode_akhir);
        $value->periode_awal = date('d F Y', $periode_awal);
        $value->periode_akhir = date('d F Y', $periode_akhir);
    }
    // Data Diri Karyawan
    $tgllahir = strtotime($rdatadiri->tgl_lahir);
    $tglmulaikerja = strtotime($rdatadiri->tgl_mulai_kerja);
    $data_diri['data']['id'] = $params['form']['id'];
    $data_diri['data']['nip'] = $params['form']['nip'];
    $data_diri['data']['nik'] = $params['form']['nik'];
    $data_diri['data']['nama'] = $params['form']['nama'];
    $data_diri['data']['jenkel'] = $params['form']['jenkel'];
    $data_diri['data']['tempat_lahir'] = $params['form']['tempat_lahir_id'];
    // $data_diri['data']['tempat_lahir'] = !empty($params['form']['tempat_lahir_id']['name']) ? $params['form']['tempat_lahir_id']['name'] : null;
    $data_diri['data']['tanggal_lahir'] = date('d F Y' , $tgllahir);
    $data_diri['data']['tgl_mulai_kerja'] = date('d F Y' , $tglmulaikerja);
    $data_diri['data']['agama'] = $params['form']['agama'];
    $data_diri['data']['status_menikah'] = $params['form']['m_status_nikah'];
    $data_diri['data']['gol_darah'] = $params['form']['gol_darah'];
    $data_diri['data']['email'] = $params['form']['email'];
    $data_diri['data']['ket_psebelumnya'] = $params['form']['ket_psebelumnya'];
    $data_diri['data']['no_handphone'] = $params['form']['no_handphone'];
    $data_diri['data']['jalan'] = $params['form']['alamat_ktp'];
    $data_diri['data']['kecamatan'] = !empty($params['form']['kecamatan_ktp_id']['name']) ? $params['form']['kecamatan_ktp_id']['name'] : null;
    $data_diri['data']['kabupatenkota'] = !empty($params['form']['kabupatenkota_ktp_id']['name']) ? $params['form']['kabupatenkota_ktp_id']['name']: null;
    $data_diri['data']['provinsi'] = !empty($params['form']['provinsi_ktp_id']['name']) ? $params['form']['provinsi_ktp_id']['name']: null;
    $data_diri['data']['kode_pos'] = $params['form']['kode_pos_ktp'];
    $data_diri['data']['foto'] = $params['form']['foto'];
    $data = [
        'data_diri' => $data_diri,
        'riwayat_keluarga' => $rkeluarga,
        'riwayat_pendidikan' => $rpendidikan,
        'riwayat_jabatan' => $rjabatan,
        'riwayat_pelatihan' => $rpelatihan,
        'riwayat_asuransi' => $rasuransi,
        'riwayat_hukuman' => $rhukuman,
        'riwayat_penghargaan' => $rpenghargaan,
        'performakerja'     => $performakerja,
    ];
    if (isset($params['print']) && $params['print'] == 1) {
        $view    = twigView();
        $content = $view->fetch('laporan/data_karyawan.html', [
            "data" => $data,
            "css"  => modulUrl() . '/assets/css/style.css',
        ]);
        echo $content;
        echo '<script type="text/javascript">window.print();setTimeout(function () { window.close(); }, 500);</script>';
    } else {
        return successResponse($response, $karyawan);
    }
});

//Pengecekan belum mengikuti pelatihan dari standart jabatan
$app->get("/m_karyawan/cekBelumPelatihan", function ($request, $response) {
    $params = $request->getParams();
    $db = $this->db;
    
        $db->select("m_standart_jabatan.*,m_pelatihan.nama as jenis_pelatihan")
        ->from("karyawan")
        ->join("left join", "r_jabatan", "r_jabatan.id = karyawan.r_jabatan_id")
        ->join("inner join", "m_standart_jabatan", "m_standart_jabatan.jabatan_id = r_jabatan.m_jabatan_id AND pelatihan_id IS NOT NULL")
        ->join("left join", "m_pelatihan", "m_pelatihan.id = m_standart_jabatan.pelatihan_id")
        ->where("karyawan.id", '=', $params['id'])
        ->orderBy('id DESC');
        $standart = $db->findAll();
        
        $riwayat_pelatihan  = $db->select("*")
                            ->from("r_diklat")
                            ->where("karyawan_id","=",$params["id"])
                            ->findAll();

        foreach ($standart as $key => $value) {
            foreach ($riwayat_pelatihan as $k => $v) {
                if ($value->pelatihan_id == $v->m_pelatihan_id) {
                    unset($standart[$key]);
                }
            }
        }
        $jumlah = count($standart);
        return successResponse($response, ["data"=>$standart,"jumlah"=>$jumlah]);

    
});

//Pengecekan belum mengikuti pelatihan dari standart jabatan
$app->get("/m_karyawan/lamakerja", function ($request, $response) {
    if (isset($_SESSION['user']['id']) && !empty($_SESSION['user']['id']) && $_SESSION['user']['type'] == 'karyawan') {
        $id_karyawan = $_SESSION['user']['id'];
    }
    $db = $this->db;
        $db->select("tgl_mulai_kerja")
        ->from("karyawan")
        ->where("karyawan.id", '=', $id_karyawan);
        $lamakerja = $db->find();     
        
        $date1 = $lamakerja->tgl_mulai_kerja;
        $date2 = date("Y-m-d");
        
        $diff = abs(strtotime($date2) - strtotime($date1));

        $years = floor($diff / (365*60*60*24));
        $months = floor(($diff - $years * 365*60*60*24) / (30*60*60*24));
        $days = floor(($diff - $years * 365*60*60*24 - $months*30*60*60*24)/ (60*60*24));

        $lamakerjanya['tahun'] = $years . " Tahun";
        $lamakerjanya['bulan'] = $months . " Bulan";
        
        return successResponse($response, ["data"=>$lamakerjanya]);
});

$app->post('/m_karyawan/import', function ($request, $response) {
    $db = $this->db;
    // print_r($_FILES);die();
    if (!empty($_FILES)) {
        $tempPath = $_FILES['file']['tmp_name'];
        $newName  = urlParsing($_FILES['file']['name']);

        $inputFileName = "./upload" . DIRECTORY_SEPARATOR . rand() . "_" . $newName;
        move_uploaded_file($tempPath, $inputFileName);
        if (file_exists($inputFileName)) {
            try {
                $inputFileType = PHPExcel_IOFactory::identify($inputFileName);
                $objReader     = PHPExcel_IOFactory::createReader($inputFileType);
                $objPHPExcel   = $objReader->load($inputFileName);
            } catch (Exception $e) {
                die('Error loading file "' . pathinfo($inputFileName, PATHINFO_BASENAME) . '": ' . $e->getMessage());
            }

            $sheet         = $objPHPExcel->getSheet(0);
            $highestRow    = $sheet->getHighestRow();
            $highestColumn = $sheet->getHighestColumn();
            $nip     = 0;
            $nik         = 0;
            $nama          = '';

            /** Get semua NIP karyawan */
            $getNip= $db->findAll("select nip from karyawan where is_deleted=0");
            $listNIP = [];
            if( !empty($getNip) ){
              foreach ($getNip as $key => $value) {
                $listNIP[] = $value->nip;
              }
            }
            /** end of - Get semua NIP karyawan */

            for ($row = 2; $row <= $highestRow; $row++) {
                $nip = $objPHPExcel->getSheet(0)->getCell('B' . $row)->getValue();

                if (isset($nip)) {
                  /** Jika nip belum terdaftar maka insert karyawan */
                  $tgllahir      = $objPHPExcel->getSheet(0)->getCell('G' . $row)->getValue();
                  $get_tgl_lahir = PHPExcel_Style_NumberFormat::toFormattedString($tgllahir,'YYYY-MM-DD' );
                    if( !in_array($nip, $listNIP) ) {
                        $data['id']                 = $objPHPExcel->getSheet(0)->getCell('A' . $row)->getValue();
                        $data['nip']                = $nip;
                        $data['nik']                = $objPHPExcel->getSheet(0)->getCell('C' . $row)->getValue();
                        $data['nama']               = $objPHPExcel->getSheet(0)->getCell('D' . $row)->getValue();
                        $data['jenkel']             = $objPHPExcel->getSheet(0)->getCell('E' . $row)->getValue();
                        $data['tgl_lahir']          = $get_tgl_lahir;
                        $data['m_status_nikah']     = $objPHPExcel->getSheet(0)->getCell('H' . $row)->getValue();
                        $data['agama']              = $objPHPExcel->getSheet(0)->getCell('I' . $row)->getValue();
                        $data['gol_darah']          = $objPHPExcel->getSheet(0)->getCell('J' . $row)->getValue(); 
                        $data['username']           = $objPHPExcel->getSheet(0)->getCell('L' . $row)->getValue(); 
                        $data['password']           = $objPHPExcel->getSheet(0)->getCell('M' . $row)->getValue();
                        $data['kewarganegaraan']    = $objPHPExcel->getSheet(0)->getCell('O' . $row)->getValue();
                        $data['keterangan']         = $objPHPExcel->getSheet(0)->getCell('P' . $row)->getValue();      
                        $data['alamat_ktp']         = $objPHPExcel->getSheet(0)->getCell('Q' . $row)->getValue(); 
                        $data['kode_pos_ktp']       = $objPHPExcel->getSheet(0)->getCell('U' . $row)->getValue();
                        $data['alamat_domisili']    = $objPHPExcel->getSheet(0)->getCell('V' . $row)->getValue();
                        $data['kode_pos_domisili']  = $objPHPExcel->getSheet(0)->getCell('Z' . $row)->getValue();
                        $data['no_handphone']       = $objPHPExcel->getSheet(0)->getCell('AA' . $row)->getValue();
                        $data['no_whatsapp']        = $objPHPExcel->getSheet(0)->getCell('AB' . $row)->getValue();
                        $data['no_telepon']         = $objPHPExcel->getSheet(0)->getCell('AC' . $row)->getValue();
                        $data['email']              = $objPHPExcel->getSheet(0)->getCell('AD' . $row)->getValue();
                        $data['bpjs_kesehatan']     = $objPHPExcel->getSheet(0)->getCell('AF' . $row)->getValue();
                        $data['bpjs_ketenagakerjaan']  = $objPHPExcel->getSheet(0)->getCell('AG' . $row)->getValue();
                        $data['ptkp']               = $objPHPExcel->getSheet(0)->getCell('AH' . $row)->getValue();                        
                        $data['ket_psebelumnya']    = $objPHPExcel->getSheet(0)->getCell('AI' . $row)->getValue();
                        
                        // print_r($data);die();
                        $insert = $db->insert("karyawan", $data);
                    }
                }
            }

            unlink($inputFileName);

            return successResponse($response, 'data berhasil di import');
        } else {
            return unprocessResponse($response, 'data gagal di import');
        }
    }
});

$app->get('/m_karyawan/migrasiKecamatan', function ($request, $response) {
    $db = $this->db;

    $kecamatan = $db->findAll("SELECT * FROM kar_districts");
    $arr_kecamatan = [];
    foreach ($kecamatan as $key => $value) {
        $arr_kecamatan[$value->name] = $value->id; 
    }

    $karyawan = $db->findAll("SELECT * FROM karyawan");
    foreach ($karyawan as $key => $value) {
        $id_kec = isset($arr_kecamatan[$value->kecamatan_ktp_id]) ? $arr_kecamatan[$value->kecamatan_ktp_id] : $value->kecamatan_ktp_id;
        $value->id_kecamatan = $id_kec;
        $db->update("karyawan",["kecamatan_ktp_id"=>$id_kec],["id"=>$value->id]);
    }
    print_die($karyawan);
});

$app->get('/m_karyawan/migrasiKota', function ($request, $response) {
    $db = $this->db;

    $karyawan = $db->findAll("SELECT kar_districts.regency_id,karyawan.* FROM
    karyawan LEFT JOIN kar_districts ON kar_districts.id = karyawan.kecamatan_ktp_id");
    $model =[];
    foreach ($karyawan as $key => $value) {
        $model[] = $db->update("karyawan",["kabupatenkota_ktp_id"=>$value->regency_id,"kabupatenkota_domisili_id"=>''],["id"=>$value->id]);
    }
    print_die($model);
});

$app->get('/m_karyawan/migrasiProv', function ($request, $response) {
    $db = $this->db;

    $karyawan = $db->findAll("SELECT
    kar_regencies.province_id,karyawan.*
FROM
    karyawan
LEFT JOIN kar_regencies ON kar_regencies.id = karyawan.kabupatenkota_ktp_id");
    $model =[];
    foreach ($karyawan as $key => $value) {
        $model[] = $db->update("karyawan",["provinsi_ktp_id"=>$value->province_id,"kabupatenkota_domisili_id"=>null],["id"=>$value->id]);
    }
    print_die($model);
});

function validasi_anggota($data, $custom = array())
{
    $validasi = array(
        'nip'                   => 'required',
        'no_kk'                   => 'required',        
        'nik'                   => 'required',
        'nama'                  => 'required',
        'jenkel'                => 'required',
        'tempat_lahir_id'                => 'required',
        'tgl_lahir'                => 'required',                
        'tgl_mulai_kerja'       => 'required',                
        'm_status_nikah'        => 'required',
        'agama'        => 'required',
        'gol_darah'        => 'required',
        'no_handphone'          => 'required',
        'no_whatsapp'          => 'required',
        'no_telepon'          => 'required',
        'email'                 => 'valid_email',
        'alamat_ktp'            => 'required',
        'provinsi_ktp'       => 'required',
        'kabupatenkota_ktp'  => 'required',
        'kecamatan_ktp'      => 'required',
        'kode_pos_ktp'          => 'required',
        'alamat_domisili'       => 'required',
        'provinsi_domisili'  => 'required',
        'kabupatenkota_domisili'   => 'required',
        'kecamatan_domisili'       => 'required',
        'kode_pos_domisili'           => 'required',
    );

    GUMP::set_field_name("nip", "NIP");
    GUMP::set_field_name("no_kk", "No Kartu Keluarga");
    GUMP::set_field_name("nik", "NIK");
    GUMP::set_field_name("nama", "Nama");
    GUMP::set_field_name("jenkel", "Jenis Kelamin");
    GUMP::set_field_name("tempat_lahir_id", "Tempat Lahir");
    GUMP::set_field_name("tgl_lahir", "Tanggal Lahir");
    GUMP::set_field_name("tgl_mulai_kerja", "Tanggal Masuk Anggota");
    GUMP::set_field_name("m_status_nikah", "Status Nikah");
    GUMP::set_field_name("agama", "Agama");
    GUMP::set_field_name("gol_darah", "Golongan Darah");
    GUMP::set_field_name("no_handphone", "Nomor Handphone");
    GUMP::set_field_name("no_whatsapp", "Nomor Whatsapp");
    GUMP::set_field_name("no_telepon", "Nomor Telepon Rumah / Darurat");
    GUMP::set_field_name("alamat_ktp", "Alamat KTP Detail");
    GUMP::set_field_name("provinsi_ktp", "Provinsi KTP");
    GUMP::set_field_name("kabupatenkota_ktp", "Kabupaten / Kota KTP");
    GUMP::set_field_name("kecamatan_ktp", "Kecamatan KTP");
    GUMP::set_field_name("kode_pos_ktp", "Kode Pos KTP");
    GUMP::set_field_name("alamat_domisili", "Alamat Domisili");
    GUMP::set_field_name("provinsi_domisili", "Provinsi Domisili");
    GUMP::set_field_name("kabupatenkota_domisili", "Kabupaten / Kota Domisili");
    GUMP::set_field_name("kecamatan_domisili", "Kecamatan Domisili");
    GUMP::set_field_name("kode_pos_domisili", "Kode Pos Domisili");

    $cek = validate($data, $validasi, $custom);
    return $cek;
}

$app->post("/m_karyawan/save_anggota_new", function ($request, $response) {
    $data     = $request->getParams();
    $db       = $this->db2;
    $validasi_anggota  = validasi_anggota($data);
    if ($validasi_anggota !== true) {
        return unprocessResponse($response, $validasi_anggota);
    }

    try {
        $data["is_anggota"] = "1";
        $data["is_kk"] = "1";

        if (isset($data["id_person"])) {
            // Gantikan Foto Lama
            if (empty($data['file_foto']['base64'])) {
                unset($data['foto']);
            } else {
                $folder = '../img/karyawan_pasfoto/' . $data['id_person'] . '/';
                //hapus foto lama
                $fotoLama = $db->select("foto")->from("karyawan")
                ->where("id", "=", $data['id_person'])->find();

                if (!empty($fotoLama->foto)) {
                    unlink($folder . $fotoLama->foto);
                }

                //upload file foto yg baru
                if (!is_dir($folder)) {
                    mkdir($folder, 0777);
                }

                $simpan_foto = base64ToFile($data['file_foto'], $folder);
                $temp        = explode(".", $simpan_foto["fileName"]);
                $newfilename = 'pasfoto-' . 'karyawan-' . $data['nip'] . '.' . end($temp);
                rename($simpan_foto['filePath'], $folder . $newfilename);

                $data['foto'] = $newfilename;
            }
            // End of Gantikan Foto Lama
            $model = $db->update("karyawan", $data, ["id" => $data["id"]]);
        } else {
            $model = $db->insert("m_person", $data);
            // Upload Foto Baru
            if (!empty($data['file_foto']['base64'])) {
                $folder = '../img/karyawan_pasfoto/' . $model->id_person . '/';
                if (!is_dir($folder)) {
                    mkdir($folder, 0777);
                }
                $simpan_foto = base64ToFile($data['file_foto'], $folder);
                $temp        = explode(".", $simpan_foto["fileName"]);
                $newfilename = 'pasfoto-' . 'karyawan-' . $data['nip'] . '.' . end($temp);
                rename($simpan_foto['filePath'], $folder . $newfilename);

                $data['foto'] = $newfilename;
            }
            $data['idnya'] = $model->id_person;
            $model = $db->update("m_person", $data, ["id_person" => $data["idnya"]]);
            // End of Upload Foto Baru
        }
        return successResponse($response, $model);
    } catch (Exception $e) {
        return unprocessResponse($response, ["terjadi masalah pada server"]);
    }
});