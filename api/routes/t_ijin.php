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
        'karyawan' => 'required',
        'tgl'  => 'required',
        'is_cuti'  => 'required',
    );
    GUMP::set_field_name("karyawan", "Karyawan");
    GUMP::set_field_name("tgl", "Tanggal Cuti");
    GUMP::set_field_name("m_cuti_id", "Tipe Cuti");
    GUMP::set_field_name("is_cuti", "Jenis Izin");
    GUMP::set_field_name("ijin", "Tipe Perizinan");
    GUMP::set_field_name("jam", "Jam");
    // GUMP::set_field_name("file_ijin", "File");
    GUMP::set_field_name("m_cuti_id", "Tipe Cuti");

    $cek = validate($data, $validasi, $custom);
    return $cek;
}

/**
 * Ambil semua t ijin
 */
$app->get("/t_ijin/index", function ($request, $response) {
    $params = $request->getParams();
    $db     = $this->db;
    $db->select('t_ijin.*, karyawan.id as karyawan_id, karyawan.nama as nama_karyawan, karyawan.nip, penyetuju.nama as nama_penyetuju, m_jabatan.nama as nama_jabatan, m_so.nama as nama_subbagian, m_cuti.id as id_cuti, m_cuti.nama as nama_cuti,count(t_ijin_detail.id) as total_hari')
        ->from("t_ijin")
        ->join("LEFT JOIN", "t_ijin_detail", "t_ijin_detail.t_ijin_id = t_ijin.id")
        ->join("LEFT JOIN", "m_cuti", "m_cuti.id = t_ijin.m_cuti_id")
        ->join("LEFT JOIN", "karyawan", "t_ijin.karyawan_id = karyawan.id")
        ->join("LEFT JOIN", "r_jabatan", "karyawan.r_jabatan_id = r_jabatan.id")
        ->join("LEFT JOIN", "m_jabatan", "r_jabatan.m_jabatan_id = m_jabatan.id")
        ->join("LEFT JOIN", "m_so", "r_jabatan.m_so_id = m_so.id")
        ->join("LEFT JOIN", "karyawan as penyetuju", "t_ijin.approved_by = penyetuju.id");

    /**
     * Filter
     */
    if (isset($params["filter"])) {
        $filter = (array) json_decode($params["filter"]);
        foreach ($filter as $key => $val) {
            $db->where($key, "LIKE", $val);
        }
    }

    if (isset($params['dateFilter']) && !empty($params['dateFilter'])) {
        $tgls = date('Y-m-d', strtotime($params['dateFilter']));
        $db->customWhere("t_ijin_detail.tgl = '" . $tgls . "' OR t_ijin.tgl_mulai = '" . $tgls . "' OR t_ijin.tgl_selesai = '" . $tgls . "'", "AND");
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

    $db->groupBy('t_ijin.id');
    $db->orderBy('t_ijin.id desc');


    if (isset($_SESSION['user']['id']) && !empty($_SESSION['user']['id']) && $_SESSION['user']['type'] == 'karyawan') {
        $db->where("karyawan.id", "=", $_SESSION['user']['id']);
    }

    $models    = $db->findAll();
    $totalItem = $db->count();

    foreach ($models as $key => $value) {
        $value->is_cuti = (string) $value->is_cuti;
        $value->jam = date("Y-m-d H:i:s",$value->jam);
        $value->karyawan = $db->find('select * from karyawan where id = ' . $value->karyawan_id);
        if (!empty($value->id_cuti)) {
            $value->m_cuti_id = ["id"=>$value->id_cuti,"nama"=>$value->nama_cuti];
        }
        $value->jabatan       = $value->nama_jabatan;
        $value->sub_bagian    = $value->nama_subbagian;
        $value->nama_file     = $value->file;
        $value->filepath_ijin = site_url() . '../img/file_ijin/' . $value->karyawan_id . '/' . $value->file;
    }
    return successResponse($response, ["list" => $models, "totalItems" => $totalItem]);
});

/**
 * Save t ijin
 */
$app->post("/t_ijin/save", function ($request, $response) {
    $data = $request->getParams();
    $db   = $this->db;
    // echo json_encode($data); die();
    
    if ($data['is_cuti'] == 1) {
        $validasi = validasi($data, ["m_cuti_id" => 'required']);
    } else if ($data['is_cuti'] == 0) {
        if ($data["ijin"] == "Sakit") {
            $validasi = validasi($data, ["file_ijin" => 'required', "ijin" => 'required']);
        } else {
            $validasi = validasi($data, ["ijin" => 'required', "jam" => 'required']);
            if (isset($data['jam']) && !empty($data['jam'])) {
                $data['jam'] = strtotime($data["set_jam"]);
            }
        }
    }

    //validasi data kosong
    if ($validasi !== true) {
        return unprocessResponse($response, $validasi);
    }



    // FORMAT DAN MEMASUKKAN DAFTAR HARI KE ARRAY
    $startDate = strtotime($data['tgl']['startDate']);
    $endDate   = strtotime($data['tgl']['endDate']);

    $data['tgl_mulai']   = date('Y-m-d', $startDate);
    $data['tgl_selesai'] = date('Y-m-d', $endDate);
    $data['karyawan_id'] = isset($data['karyawan']['id']) ? $data['karyawan']['id'] : '';
    $data['status']      = 'pending';


    if (isset($data["m_cuti_id"]) && !empty($data["m_cuti_id"])) {
        if ($data["tgl_mulai"]<$data["m_cuti_id"]["tgl_aktif"] || $data["tgl_selesai"]>$data["m_cuti_id"]["tgl_nonaktif"]) {
            return unprocessResponse($response, ["Periode Melebihi Masa Aktif Cuti"]);   
        }
    }

    //validasi data sama
    $cekTanggal = $db->select("*")
        ->from('t_ijin')
        ->where("t_ijin.karyawan_id", "=", $data["karyawan_id"])
        ->andWhere("t_ijin.tgl_mulai", "=", $data['tgl_mulai'])
        ->andWhere("t_ijin.tgl_selesai", "=", $data['tgl_selesai'])
        ->find();

    if ($startDate != $endDate && !empty($cekTanggal) && $cekTanggal->id != isset($data['id'])) {
        return unprocessResponse($response, ['Periode tanggal izin telah diajukan oleh karyawan ini']);
    }

    $initDay = $startDate;
    $listDay = [];
    // MENGHITUNG SELISIH HARI

    $begin    = new DateTime($data['tgl_mulai']);
    $plus1day = date('Y-m-d', strtotime( $data['tgl_selesai'] . "+1 days"));

    $end = new DateTime($plus1day);

    $period = new DatePeriod($begin, new DateInterval('P1D'), $end);

    foreach ($period as $dt) {
        $listDay[] = $dt->format("Y-m-d");
    }


    if ($data['is_cuti'] == 1) {
        $nama_cuti = $data["m_cuti_id"]["nama"];
        $data['ijin'] = 'Cuti';
        $data["jumlah_cuti"] = count($listDay);
        if (count($listDay) > $data['m_cuti_id']['sisa_cuti']) {
            return unprocessResponse($response, ['Sisa Cuti Tinggal '. $data['m_cuti_id']['sisa_cuti']]);
        }
    }


    $data['m_cuti_id']   = isset($data['m_cuti_id']['id']) ? $data['m_cuti_id']['id'] : '';
    // die();
    try {
        if(!empty($data['file_ijin']['filesize']) && $data['file_ijin']['filesize'] > 5097152) { //2 MB (size is also in bytes)
            return unprocessResponse($response, ["Gagal Karena Ukuran File melebihi 2 MB"]);
        } else {
            if (isset($data["id"])) {
                if (!empty($data['file_ijin']['base64'])) {
                    $folder = "../img/file_ijin/" . $data['karyawan_id'] . '/';
                    //hapus file lama
                    $fileLama = $db->select("file")->from("t_ijin")
                        ->where("id", "=", $data['id'])
                        ->find();

                    if (!empty($fileLama->file)) {
                        unlink($folder . $fileLama->file);
                    }

                    //upload file yg baru
                    if (!is_dir($folder)) {
                        mkdir($folder, 0777);
                    }
                    $simpan_foto = base64ToFile($data['file_ijin'], $folder);
                    $temp        = explode(".", $simpan_foto["fileName"]);
                    $riwfile     = $db->find("select * from t_ijin order by id desc");
                    $gid         = (isset($riwfile->id)) ? $riwfile->id + 1 : 1;
                    $newfilename = "fileijin_" . $gid . '_' . $data['karyawan_id'] . "." . end($temp);
                    rename($simpan_foto['filePath'], $folder . $newfilename);
                    $data['file'] = $newfilename;
                }
                if (empty($data['file_ijin']) && $data['is_cuti'] == '1') {
                    $folder = "../img/file_ijin/" . $data['karyawan_id'] . '/';

                    //hapus file lama
                    $fileLama = $db->select("file")->from("t_ijin")
                        ->where("id", "=", $data['id'])
                        ->find();

                    if (!empty($fileLama->file)) {
                        unlink($folder . $fileLama->file);
                    }
                    $data['file'] = '';
                }
                $model  = $db->update("t_ijin", $data, ["id" => $data["id"]]);
                $delete = $db->delete('t_ijin_detail', array('t_ijin_id' => $model->id));

            } else {
                if (!empty($data['file_ijin']['base64'])) {
                    $folder = "../img/file_ijin/" . $data['karyawan_id'] . "/";
                    if (!is_dir($folder)) {
                        mkdir($folder, 0777);
                    }
                    $simpan_foto = base64ToFile($data['file_ijin'], $folder);
                    $temp        = explode(".", $simpan_foto["fileName"]);
                    $riwfile     = $db->find("select * from t_ijin order by id desc");
                    $gid         = (isset($riwfile->id)) ? $riwfile->id + 1 : 1;
                    $newfilename = "fileijin_" . $gid . '_' . $data['karyawan_id'] . "." . end($temp);
                    rename($simpan_foto['filePath'], $folder . $newfilename);
                    $data['file'] = $newfilename;
                }
                // $data["nama_cuti"] = $data["m_cuti_id"]["nama"];
                $data["m_cuti_id"] = (!empty($data["m_cuti_id"]) ? $data["m_cuti_id"] : 0);
                $model = $db->insert("t_ijin", $data);
            }

            if ($model) {
                //kirim email
                if ($data["is_cuti"]==1) {
                    $set_ijin = $nama_cuti;
                }else{
                    if ($data["ijin"]!="Sakit") {
                        $set_jam = date("H:i",strtotime($data["set_jam"]));
                        $set_ijin = $data["ijin"]." - ".$set_jam;
                    }else{
                        $set_ijin = $data["ijin"];
                    }
                }
            $getKar = $db->select("karyawan.*,r_jabatan.m_so_id,m_so.parent_id as so_atasan")
            ->from("karyawan")
            ->leftJoin("r_jabatan","r_jabatan.id = karyawan.r_jabatan_id")
            ->leftJoin("m_so","m_so.id = r_jabatan.m_so_id")
            ->where("karyawan.id","=",$data["karyawan"]["id"])
            ->find();

            $getAtasan = $db->select("karyawan.*,r_jabatan.m_so_id")
                ->from("r_jabatan")
                ->innerJoin("karyawan","r_jabatan.id = karyawan.r_jabatan_id")
                ->where("r_jabatan.m_so_id","=",$getKar->so_atasan)
                ->find();

            $set_ket = isset($data["keterangan"]) ? $data["keterangan"] : '';
            $periode = date("d-m-Y",strtotime($data['tgl']['startDate'])).' s/d '.date("d-m-Y",strtotime($data['tgl']['endDate']));

                $content = '
                '.date("d-m-Y , H:i").'
                <h4>Pengajuan Izin</h4>
                <table>
                    <tr>
                        <td style="width:150px;">Nama</td>
                        <td>:</td>
                        <td>'.$data["karyawan"]["nama"].'</td>
                    </tr>
                    <tr>
                        <td style="width:150px;">Jabatan</td>
                        <td>:</td>
                        <td>'.$data["karyawan"]["nama_jabatan"].'</td>
                    </tr>
                    <tr>
                        <td style="width:150px;">Sub Bagian</td>
                        <td>:</td>
                        <td>'.$data["karyawan"]["sub_bagian"].'</td>
                    </tr>
                    <tr>
                        <td style="width:150px;">Jenis Izin</td>
                        <td>:</td>
                        <td>'.$set_ijin.'</td>
                    </tr>
                    <tr>
                        <td style="width:150px;">Tanggal Izin</td>
                        <td>:</td>
                        <td>'.$periode.'</td>
                    </tr>
                    <tr>
                        <td style="width:150px;">Keterangan </td>
                        <td>:</td>
                        <td>'.$set_ket .'</td>
                    </tr>
                </table>';

                $pesan_email = "";
                if (isset($getAtasan->email) && !empty($getAtasan->email)) {
                    $mail = sendBlastMail("Pengajuan Izin",$getAtasan->nama,$getAtasan->email,$content);
                    if ($mail["status"]==true) {
                        $pesan_email = " , Sukses Kirim Email";
                    }else{
                        $pesan_email = " , Gagal Kirim Email";
                    }
                }


                // MEMBUAT QUERY SENDIRI DAN MENJALANKANNYA DENGAN $db->run();
                $query     = "INSERT INTO t_ijin_detail (t_ijin_id, tgl) VALUES ";
                $listValue = [];
                foreach ($listDay as $val) {
                    $listValue[] = "('$model->id', '$val')";
                }

                $query .= implode(',', $listValue);
                $query .= ";";

                $insertDetail = $db->run($query);
            }
        }
        return successResponse($response, ["data"=>$model,"pesan_email"=>$pesan_email]);
    } catch (Exception $e) {
        return unprocessResponse($response, $e);
    }
});

/**
 * Hapus t ijin
 */
$app->post("/t_ijin/hapus", function ($request, $response) {
    $data = $request->getParams();
    $db   = $this->db;
    try {
        $cek = $db->select('*')
            ->from('t_ijin')
            ->where('id', '=', $data['id'])
            ->find();
        $folder = "../img/file_ijin/" . $data['karyawan_id'] . '/';
        if (!empty($cek->file)) {
            if (!empty($cek->file)) {
                unlink($folder . $cek->file);
            }
        }
        $delete = $db->delete('t_ijin_detail', array('t_ijin_id' => $data["id"]));
        $model  = $db->delete("t_ijin", ["id" => $data["id"]]);
        return successResponse($response, $model);
    } catch (Exception $e) {
        return unprocessResponse($response, ["terjadi masalah pada server"]);
    }
    return unprocessResponse($response, $validasi);
});

/**
 * Ambil Karyawan
 */
$app->get("/t_ijin/listKar", function ($request, $response) {
    $params = $request->getParams();
    $db     = $this->db;
    $db->select("karyawan.id, karyawan.nama, r_jabatan.m_jabatan_id, m_jabatan.nama as nama_jabatan, m_so.nama as sub_bagian")
        ->from("karyawan")
        ->join("LEFT JOIN", "r_jabatan", "r_jabatan.id = karyawan.r_jabatan_id")
        ->join("LEFT JOIN", "m_jabatan", "m_jabatan.id = r_jabatan.m_jabatan_id")
        ->join("LEFT JOIN", "m_so", "m_so.id = r_jabatan.m_so_id")
        ->customWhere('karyawan.status_karyawan != "KELUAR" || karyawan.status_karyawan IS NULL', 'AND')
        ->andWhere("karyawan.status_karyawan", "!=", "KELUAR");
    if (isset($_SESSION['user']['id']) && !empty($_SESSION['user']['id']) && $_SESSION['user']['type'] == 'karyawan') {
        $db->where("karyawan.id", "=", $_SESSION['user']['id']);
    }
    $models = $db->findAll();
    return successResponse($response, $models);
});

/**
 * Ambil Cuti
 */
$app->get("/t_ijin/listCut", function ($request, $response) {
    $params = $request->getParams();
    $db     = $this->db;
    $cuti = [];
    if (isset($_SESSION['user']['id']) && !empty($_SESSION['user']['id']) && $_SESSION['user']['type'] == 'karyawan') {
        $id_karyawan = $_SESSION['user']['id'];
    }

    if (isset($params["karyawan_id"]) && !empty($params["karyawan_id"])) {
        $id_karyawan = $params["karyawan_id"];
    }

    if (isset($id_karyawan) && !empty($id_karyawan)) {
        //get all cuti
        $db->select("m_cuti.*")
        ->from("m_cuti")
        // ->customWhere(' '.date("Y-m-d").' BETWEEN  tgl_aktif AND tgl_nonaktif ',"AND")
        ->customWhere("tgl_aktif <= '".date("Y-m-d")."' AND tgl_nonaktif >= '".date("Y-m-d")."'  ","AND")
        ->where("m_cuti.is_deleted", "=", 0);
        $cuti = $db->findAll();

        $tahun_depan =date('Y', strtotime('+1 year'));

        foreach ($cuti as $key => $value) {
            // $value->tgl_awal_cuti = date("Y").date("-m-d",strtotime($value->tgl_aktif));
            // $value->tgl_akhir_cuti = $tahun_depan.date("-m-d",strtotime($value->tgl_nonaktif));
            $value->tgl_awal_cuti = date("Y-m-d",strtotime($value->tgl_aktif));
            $value->tgl_akhir_cuti = date("Y-m-d",strtotime($value->tgl_nonaktif));
            if ($value->type=='reguler') {
                //get sisa
                $getSisa = $db->select("COUNT(t_ijin_detail.tgl) as total_cuti")
                ->from("t_ijin")
                ->leftJoin("t_ijin_detail","t_ijin_detail.t_ijin_id = t_ijin.id")
                ->where("t_ijin.karyawan_id","=",$id_karyawan)
                ->andWhere("t_ijin.status","=",'approve')
                ->where("m_cuti_id","=",$value->id)
                ->where("t_ijin_detail.tgl",">=",$value->tgl_awal_cuti)
                ->where("t_ijin_detail.tgl","<=",$value->tgl_akhir_cuti)
                ->find();

                $value->ambil_cuti = isset($getSisa->total_cuti) ? $getSisa->total_cuti : 0;
                $value->sisa_cuti = $value->lama - $value->ambil_cuti;
            }else{
                $value->sisa_cuti = $value->lama;
            }
        }

    }
    return successResponse($response, $cuti);
});

/**
 * Ambil Jabatan
 */
$app->get("/t_ijin/getJabatan", function ($request, $response) {
    $params = $request->getParams();
    $db     = $this->db;
    $db->select("*")
        ->from("m_jabatan")
        ->where("m_jabatan.is_deleted", "=", 0);
    $models = $db->findAll();
    return successResponse($response, $models);
});



/**
 * Ambil Total Izin
 */
$app->get("/t_ijin/totalIzin", function ($request, $response) {
    $params = $request->getParams();
    $db     = $this->db;
    $izin = [];
    $izin["Pulang Lebih Awal"] = array(
        "nama" => "Pulang Lebih Awal",
        "total" => 0
    );
    $izin["Terlambat"] = array(
        "nama" => "Terlambat",
        "total" => 0
    );
    $izin["Sakit"] = array(
        "nama" => "Sakit",
        "total" => 0
    );
    if (isset($_SESSION['user']['id']) && !empty($_SESSION['user']['id']) && $_SESSION['user']['type'] == 'karyawan') {
        $getSisa = $db->select("COUNT(t_ijin_detail.tgl) as total,t_ijin.ijin")
                ->from("t_ijin")
                ->leftJoin("t_ijin_detail","t_ijin_detail.t_ijin_id = t_ijin.id")
                ->where("t_ijin.status","=",'approve')
                ->where("t_ijin.karyawan_id","=",$_SESSION['user']['id'])
                ->where("MONTH(t_ijin_detail.tgl)","=",date("m"))
                ->groupBy("t_ijin.ijin")
                ->findAll();
        foreach ($getSisa as $key => $value) {
            if ($value->ijin == "Sakit") {
                $izin["Sakit"]["total"] += $value->total;
            }else if ($value->ijin == "Terlambat") {
                $izin["Terlambat"]["total"] += $value->total;
            }else if ($value->ijin == "Pulang Lebih Awal") {
                $izin["Pulang Lebih Awal"]["total"] += $value->total;
            }
        }

    }
    $bulan = getBulanIndo(date("m"));

    return successResponse($response, ["izin" => $izin, "bulan" => $bulan ]);
});


// IMPORT
$app->post('/t_ijin/import', function ($request, $response) {
    $db = $this->db;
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

            $db->select("karyawan.*")
                ->from("karyawan");
            $karyawan = $db->findAll();

            for ($row = 1; $row <= $highestRow; $row++) {
                $tglmulai      = $objPHPExcel->getSheet(0)->getCell('D' . $row)->getValue();
                $tglselesai      = $objPHPExcel->getSheet(0)->getCell('E' . $row)->getValue();
                $get_tgl_mulai = PHPExcel_Style_NumberFormat::toFormattedString($tglmulai,'YYYY-MM-DD' );
                $get_tgl_selesai = PHPExcel_Style_NumberFormat::toFormattedString($tglselesai,'YYYY-MM-DD' );
                $jenisijin = $objPHPExcel->getSheet(0)->getCell('C' . $row)->getValue();
                $nipkaryawan = $objPHPExcel->getSheet(0)->getCell('A' . $row)->getValue();

                foreach ($karyawan as $key => $value) {
                    if ($nipkaryawan == $value->nip) {
                        $data['karyawan_id'] = $value->id;
                    }
                }
                // Data Import
                $data['ijin']               = ucwords($jenisijin);
                $data['tgl_mulai']          = $get_tgl_mulai;
                $data['tgl_selesai']        = $get_tgl_selesai;
                $data['jumlah_cuti']        = $objPHPExcel->getSheet(0)->getCell('F' . $row)->getCalculatedValue();
                $data['m_cuti_id']          = 1;
                $data['status']             = 'approve';
                $data['approved_by']        = 1;
                $data['created_at']         = strtotime("now");
                $data['created_by']         = 1;
                $data['created_type']       = 'admin';
                $model = $db->insert("t_ijin", $data);

                if ($model) {
                    $listDay = [];
                    // MENGHITUNG SELISIH HARI

                    $begin    = new DateTime($data['tgl_mulai']);
                    $plus1day = date('Y-m-d', strtotime( $data['tgl_selesai'] . "+1 days"));

                    $end = new DateTime($plus1day);

                    $period = new DatePeriod($begin, new DateInterval('P1D'), $end);

                    foreach ($period as $dt) {
                        $listDay[] = $dt->format("Y-m-d");
                    }
                    // MEMBUAT QUERY SENDIRI DAN MENJALANKANNYA DENGAN $db->run();
                    $query     = "INSERT INTO t_ijin_detail (t_ijin_id, tgl) VALUES ";
                    $listValue = [];
                    foreach ($listDay as $val) {
                        $listValue[] = "('$model->id', '$val')";
                    }

                    $query .= implode(',', $listValue);
                    $query .= ";";

                    $insertDetail = $db->run($query);
                }
            }

            unlink($inputFileName);

            return successResponse($response, 'data berhasil di import');
        } else {
            return unprocessResponse($response, 'data gagal di import');
        }
    }
});