<?php
$app->get('/', function ($request, $responsep) {
});
/**
 * Ambil session user
 */

$app->get('/site/cekKirimEmail', function ($request, $response) {
    
    $content = '
                '.date("d-m-Y , H:i").'
                <h4>Pengajuan Izin</h4>
                <table>
                    <tr>
                        <td style="width:150px;">Nama</td>
                        <td>:</td>
                        <td>'.''.'</td>
                    </tr>
                    <tr>
                        <td style="width:150px;">Jabatan</td>
                        <td>:</td>
                        <td>'.''.'</td>
                    </tr>
                    <tr>
                        <td style="width:150px;">Sub Bagian</td>
                        <td>:</td>
                        <td>'.''.'</td>
                    </tr>
                    <tr>
                        <td style="width:150px;">Jenis Izin</td>
                        <td>:</td>
                        <td>'.''.'</td>
                    </tr>
                    <tr>
                        <td style="width:150px;">Tanggal Izin</td>
                        <td>:</td>
                        <td>'.''.'</td>
                    </tr>
                    <tr>
                        <td style="width:150px;">Keterangan </td>
                        <td>:</td>
                        <td>'.'' .'</td>
                    </tr>
                </table>';

                $pesan_email = "";

                $mail = sendBlastMail2("Pengajuan Izin","TESTING","icus.yusron@gmail.com",$content);
                if ($mail["status"]==true) {
                        $pesan_email = " , Sukses Kirim Email";
                }else{
                        $pesan_email = " , Gagal Kirim Email";
                }
                


    return successResponse($response, $mail);
    
});


$app->get('/site/session', function ($request, $response) {
    if (isset($_SESSION['user']['m_roles_id'])) {
        return successResponse($response, $_SESSION);
    }
    return unprocessResponse($response, ['undefined']);
})->setName('session');
/**
 * Proses login
 */
$app->post('/site/login', function ($request, $response) {
    $params   = $request->getParams();
    $sql      = $this->db;
    $username = isset($params['username']) ? $params['username'] : '';
    $password = isset($params['password']) ? $params['password'] : '';
    /**
     * Login Admin
     */
    $sql->select("m_user.*, m_roles.akses")
        ->from("m_user")
        ->leftJoin("m_roles", "m_roles.id = m_user.m_roles_id")
        ->where("username", "=", $username)
        ->andWhere("password", "=", sha1($password));
    $model = $sql->find();
    /**
     * Simpan user ke dalam session
     */
    if (isset($model->id)) {
        $_SESSION['user']['id']         = $model->id;
        $_SESSION['user']['username']   = $model->username;
        $_SESSION['user']['nama']       = $model->nama;
        $_SESSION['user']['m_roles_id'] = $model->m_roles_id;
        $_SESSION['user']['akses']      = json_decode($model->akses);
        $_SESSION['user']['type']       = 'admin';
        return successResponse($response, $_SESSION);
    }else{
       /**
         * Login Karyawan
         */ 

       $sql->select("karyawan.*, m_roles.akses,m_so.nama as nama_sub,m_jabatan.nama as nama_jabatan,r_jabatan.m_so_id")
        ->from("karyawan")
        ->leftJoin("m_roles", "m_roles.id = karyawan.akses_login")
        ->leftJoin("r_jabatan", "r_jabatan.id = karyawan.r_jabatan_id")
        ->leftJoin("m_jabatan", "m_jabatan.id = r_jabatan.m_jabatan_id")
        ->leftJoin("m_so", "m_so.id = r_jabatan.m_so_id")
        ->where("karyawan.username", "=", $username)
        ->andWhere("karyawan.password", "=", $password)
        ->andWhere("karyawan.status_karyawan", "!=", "KELUAR");
        $karyawan = $sql->find();

        if (isset($karyawan->id)) {
            $_SESSION['user']['id']         = $karyawan->id;
            $_SESSION['user']['username']   = $karyawan->username;
            $_SESSION['user']['nama']       = $karyawan->nama;
            $_SESSION['user']['m_roles_id'] = $karyawan->akses_login;
            $_SESSION['user']['akses']      = json_decode($karyawan->akses);
            $_SESSION['user']['type']       = 'karyawan';
            $_SESSION['user']['foto']       = $karyawan->foto;
            $_SESSION['user']['nip']       = $karyawan->nip;
            $_SESSION['user']['nama_jabatan']       = $karyawan->nama_jabatan;
            $_SESSION['user']['nama_sub']       = $karyawan->nama_sub;
            $_SESSION['user']['so_id']       = $karyawan->m_so_id;

            return successResponse($response, $_SESSION);
        }else{
            return unprocessResponse($response, ['Authentication Systems gagal, username atau password Anda salah.']);
        }

    }
})->setName('login');
/**
 * Hapus semua session
 */
$app->get('/site/logout', function ($request, $response) {
    session_destroy();
    return successResponse($response, []);
})->setName('logout');


$app->get('/site/getHierarki', function ($request, $response) {
   $params = $request->getParams();
    $db     = $this->db;
    $db->select("id,nama,parent_id")
        ->from("m_so");
    $allmenu = $db->findAll();

    $get_Id = buildTreeV2($allmenu,1);


    return successResponse($response, $get_Id);

});

$app->get('/site/base_url', function ($request, $response) {
    return successResponse($response, ['base_url' => str_replace('api/', '', site_url()), 'acc_dir' => config("MODUL_ACC_PATH")]);
});

$app->get('/site/jumlahSakit', function ($request, $response) {
   $params = $request->getParams();
    $db     = $this->db;
    $db->select("m_so.*")
        ->from("m_so")
        ->where("m_so.is_deleted","=","0")
        ->where("m_so.type","=","departemen");
    $departemen = $db->findAll();

    $getAllSo = getAllSo();
    $arr_jumlah = [];  $grafik = [];
    $sakit = [];
    foreach ($departemen as $key => $value) {
        $get_Id = buildTreeV2($getAllSo,$value->id);

        $db->select("t_ijin.*,count(t_ijin.id) as jumlah,m_so_id")
        ->from("t_ijin")
        // ->leftJoin("t_ijin_detail","t_ijin_detail.t_ijin_id = t_ijin.id")
        ->leftJoin("karyawan","karyawan.id = t_ijin.karyawan_id")
        ->leftJoin("r_jabatan","r_jabatan.id = karyawan.r_jabatan_id")
        ->where("t_ijin.is_cuti","=",0)
        ->where("t_ijin.status","=","approve")
        ->groupBy("r_jabatan.m_so_id,karyawan.id");

        if (isset($params["type"]) && !empty($params["type"]) ) {
            $db->where("t_ijin.ijin","=",$params["type"]);
        }

        if (isset($params["startDate"]) && !empty($params["startDate"])) {
           /* $db->customWhere("(t_ijin.tgl_mulai >= '".$params["startDate"]."' 
                AND t_ijin.tgl_selesai  <= '".$params["endDate"]."') 
                OR (t_ijin.tgl_mulai <= '".$params["startDate"]."' 
                AND t_ijin.tgl_selesai  >= '".$params["endDate"]."')  ", "AND");*/

            $db->customWhere("(t_ijin.tgl_mulai BETWEEN '".$params["startDate"]."'  AND '".$params["endDate"]."' ) OR  (t_ijin.tgl_selesai BETWEEN '".$params["startDate"]."' AND '".$params["endDate"]."' ) OR ('".$params["startDate"]."'  BETWEEN t_ijin.tgl_mulai  AND t_ijin.tgl_selesai ) OR ('".$params["endDate"]."'  BETWEEN t_ijin.tgl_mulai  AND t_ijin.tgl_selesai ) ", "AND");
            
        }

        $db->customWhere("r_jabatan.m_so_id IN (" . implode(",", $get_Id) . ")", "AND");

        $sakit = $db->findAll();

        foreach ($sakit as $k => $v) {
        $arr_jumlah[$value->id] = (isset($arr_jumlah[$value->id]) ? $arr_jumlah[$value->id]  : 0) + $v->jumlah; 
        }

        $jumlah = isset($arr_jumlah[$value->id]) ? $arr_jumlah[$value->id] : 0;
        $grafik[] = ["values" => [$jumlah], "text" => $value->nama.' : '.$jumlah ];
        $value->jumlah = $jumlah;

    }

    // die();
    return successResponse($response, $grafik);

});

$app->get('/site/jumlahCuti', function ($request, $response) {
   $params = $request->getParams();
    $db     = $this->db;
    $db->select("m_so.*")
        ->from("m_so")
        ->where("m_so.is_deleted","=","0")
        ->where("m_so.type","=","departemen");
    $departemen = $db->findAll();

    $getAllSo = getAllSo();
    $arr_jumlah = [];  $grafik = [];
    $cuti = [];
    foreach ($departemen as $key => $value) {
        $get_Id = buildTreeV2($getAllSo,$value->id);

        $db->select("t_ijin.*,count(t_ijin.id) as jumlah,m_so_id")
        ->from("t_ijin")
        // ->leftJoin("t_ijin_detail","t_ijin_detail.t_ijin_id = t_ijin.id")
        ->leftJoin("karyawan","karyawan.id = t_ijin.karyawan_id")
        ->leftJoin("r_jabatan","r_jabatan.id = karyawan.r_jabatan_id")
        ->where("t_ijin.is_cuti","=",1)
        ->where("t_ijin.status","=","approve")
        ->groupBy("r_jabatan.m_so_id,karyawan.id");

        if (isset($params["type"]) && !empty($params["type"]) ) {
            $db->where("t_ijin.m_cuti_id","=",$params["type"]);
        }

        if (isset($params["startDate"]) && !empty($params["startDate"])) {
           /* $db->customWhere("(t_ijin.tgl_mulai >= '".$params["startDate"]."' 
                AND t_ijin.tgl_selesai  <= '".$params["endDate"]."') 
                OR (t_ijin.tgl_mulai <= '".$params["startDate"]."' 
                AND t_ijin.tgl_selesai  >= '".$params["endDate"]."')  ", "AND");*/

            $db->customWhere("(t_ijin.tgl_mulai BETWEEN '".$params["startDate"]."'  AND '".$params["endDate"]."' ) OR  (t_ijin.tgl_selesai BETWEEN '".$params["startDate"]."' AND '".$params["endDate"]."' ) OR ('".$params["startDate"]."'  BETWEEN t_ijin.tgl_mulai  AND t_ijin.tgl_selesai ) OR ('".$params["endDate"]."'  BETWEEN t_ijin.tgl_mulai  AND t_ijin.tgl_selesai ) ", "AND");
        }

        $db->customWhere("r_jabatan.m_so_id IN (" . implode(",", $get_Id) . ")", "AND");

        $cuti = $db->findAll();

        foreach ($cuti as $k => $v) {
        $arr_jumlah[$value->id] = (isset($arr_jumlah[$value->id]) ? $arr_jumlah[$value->id]  : 0) + $v->jumlah; 
        }

        $jumlah = isset($arr_jumlah[$value->id]) ? $arr_jumlah[$value->id] : 0;
        $grafik[] = ["values" => [$jumlah], "text" => $value->nama.' : '.$jumlah ];
        $value->jumlah = $jumlah;

    }

    // die();
    return successResponse($response, $grafik);

});

$app->get('/site/jumlahSanksi', function ($request, $response) {
   $params = $request->getParams();
    $db     = $this->db;
    $db->select("m_so.*")
        ->from("m_so")
        ->where("m_so.is_deleted","=","0")
        ->where("m_so.type","=","departemen");
    $departemen = $db->findAll();

    $getAllSo = getAllSo();
    $arr_jumlah = [];  $grafik = [];
    $sanksi = [];
    foreach ($departemen as $key => $value) {
        $get_Id = buildTreeV2($getAllSo,$value->id);

        $db->select("r_hukuman.*,count(r_hukuman.id) as jumlah,m_so_id")
        ->from("r_hukuman")
        ->leftJoin("karyawan","karyawan.id = r_hukuman.karyawan_id")
        ->leftJoin("r_jabatan","r_jabatan.id = karyawan.r_jabatan_id")
        ->groupBy("r_jabatan.m_so_id,karyawan.id");

        if (isset($params["startDate"]) && !empty($params["startDate"])) {
            /*$db->customWhere("(r_hukuman.tanggal_mulai >= '".$params["startDate"]."' 
                AND r_hukuman.tanggal_selesai  <= '".$params["endDate"]."') 
                OR (r_hukuman.tanggal_mulai <= '".$params["startDate"]."' 
                AND r_hukuman.tanggal_selesai  >= '".$params["endDate"]."')  ", "AND");*/

            $db->customWhere("(r_hukuman.tanggal_mulai BETWEEN '".$params["startDate"]."'  AND '".$params["endDate"]."' ) OR  (r_hukuman.tanggal_selesai BETWEEN '".$params["startDate"]."' AND '".$params["endDate"]."' ) OR ('".$params["startDate"]."'  BETWEEN r_hukuman.tanggal_mulai  AND r_hukuman.tanggal_selesai ) OR ('".$params["endDate"]."'  BETWEEN r_hukuman.tanggal_mulai  AND r_hukuman.tanggal_selesai ) ", "AND");
        }

        $db->customWhere("r_jabatan.m_so_id IN (" . implode(",", $get_Id) . ")", "AND");

        $sanksi = $db->findAll();

        foreach ($sanksi as $k => $v) {
        $arr_jumlah[$value->id] = (isset($arr_jumlah[$value->id]) ? $arr_jumlah[$value->id]  : 0) + $v->jumlah; 
        }

        $jumlah = isset($arr_jumlah[$value->id]) ? $arr_jumlah[$value->id] : 0;
        $grafik[] = ["values" => [$jumlah], "text" => $value->nama.' : '.$jumlah ];
        $value->jumlah = $jumlah;

    }

    // die();
    return successResponse($response, $grafik);

});


$app->get('/site/jumlahPelatihan', function ($request, $response) {
   $params = $request->getParams();
    $db     = $this->db;
    $db->select("m_so.*")
        ->from("m_so")
        ->where("m_so.is_deleted","=","0")
        ->where("m_so.type","=","departemen");
    $departemen = $db->findAll();

    $getAllSo = getAllSo();
    $arr_jumlah = [];  $grafik = [];
    $sanksi = [];
    foreach ($departemen as $key => $value) {
        $get_Id = buildTreeV2($getAllSo,$value->id);

        $db->select("r_diklat.*,count(r_diklat.id) as jumlah,m_so_id")
        ->from("r_diklat")
        ->leftJoin("karyawan","karyawan.id = r_diklat.karyawan_id")
        ->leftJoin("r_jabatan","r_jabatan.id = karyawan.r_jabatan_id")
        ->groupBy("r_jabatan.m_so_id,karyawan.id");

        if (isset($params["startDate"]) && !empty($params["startDate"])) {
            /*$db->customWhere("(r_diklat.tanggal_diklat >= '".$params["startDate"]."' 
                AND r_diklat.tanggal_selesai_diklat  <= '".$params["endDate"]."') 
                OR (r_diklat.tanggal_diklat <= '".$params["startDate"]."' 
                AND r_diklat.tanggal_selesai_diklat  >= '".$params["endDate"]."')  ", "AND");*/
             $db->customWhere("(tanggal_diklat BETWEEN '".$params["startDate"]."'  AND '".$params["endDate"]."' ) OR  (tanggal_selesai_diklat BETWEEN '".$params["startDate"]."' AND '".$params["endDate"]."' ) OR ('".$params["startDate"]."'  BETWEEN tanggal_diklat  AND tanggal_selesai_diklat ) OR ('".$params["endDate"]."'  BETWEEN tanggal_diklat  AND tanggal_selesai_diklat ) ", "AND");
        }

        $db->customWhere("r_jabatan.m_so_id IN (" . implode(",", $get_Id) . ")", "AND");

        $sanksi = $db->findAll();

        foreach ($sanksi as $k => $v) {
        $arr_jumlah[$value->id] = (isset($arr_jumlah[$value->id]) ? $arr_jumlah[$value->id]  : 0) + $v->jumlah; 
        }

        $jumlah = isset($arr_jumlah[$value->id]) ? $arr_jumlah[$value->id] : 0;
        $grafik[] = ["values" => [$jumlah], "text" => $value->nama.' : '.$jumlah ];
        $value->jumlah = $jumlah;

    }

    // die();
    return successResponse($response, $grafik);

});

$app->get('/site/totalMasukKeluar', function ($request, $response) {
   $params = $request->getParams();
    $db     = $this->db;
    
    $db->select("karyawan.*,count(karyawan.id) as jumlah")
        ->from("karyawan")
        ->where("status_karyawan","!=","KELUAR");
    if (isset($params["allPeriode"]) && $params["allPeriode"] == "false") {
        $db->customWhere("FROM_UNIXTIME(karyawan.created_at ,'%Y-%m-%d') >= '" . $params["startDate"] . "' ", "AND");
        $db->customWhere("FROM_UNIXTIME(karyawan.created_at ,'%Y-%m-%d') <= '" . $params["endDate"] . "' ", "AND");
    }
    $jumlah_masuk = $db->find();

    $db->select("karyawan.*,count(karyawan.id) as jumlah")
        ->from("karyawan")
        ->where("status_karyawan","=","KELUAR");
    $jumlah_keluar = $db->find();
    if (isset($params["allPeriode"]) && $params["allPeriode"] == "false") {
        $db->customWhere("FROM_UNIXTIME(karyawan.created_at ,'%Y-%m-%d') >= '" . $params["startDate"] . "' ", "AND");
        $db->customWhere("FROM_UNIXTIME(karyawan.created_at ,'%Y-%m-%d') <= '" . $params["endDate"] . "' ", "AND");
    }

    $masuk = isset($jumlah_masuk->jumlah) ? (int) $jumlah_masuk->jumlah : 0;
    $keluar = isset($jumlah_keluar->jumlah) ? (int) $jumlah_keluar->jumlah : 0;

    return successResponse($response, ["masuk"=>$masuk,"keluar"=>$keluar]);
});

$app->get('/site/migrasiMutasi', function ($request, $response) {
   $params = $request->getParams();
    $db     = $this->db;
    
    $db->select("karyawan.*")
        ->from("karyawan");
    $karyawan = $db->findAll();
    $arr_mutasi = [];
    foreach ($karyawan as $key => $value) {
        if (isset($value->so_id) && !empty($value->so_id)) {
            $mutasi = array(
                "karyawan_id" => $value->id,
                "tgl_mulai" => $value->tgl_mulai_kerja,
                "m_so_id" => $value->so_id,
                "m_jabatan_id" => $value->jabatan,
                "r_jabatan_sebelumnya" => 0,
                "status_karyawan" => $value->status_karyawan,
                "status" => "SK"
            );

            $insert_mutasi = $db->insert("r_jabatan",$mutasi);
            $arr_mutasi[] = $insert_mutasi;
            $db->update("karyawan",["r_jabatan_id"=>$insert_mutasi->id],["id"=>$value->id]);
        }
    }

    return successResponse($response, $arr_mutasi);
});

$app->get('/site/migrasiKeluarga', function ($request, $response) {
   $params = $request->getParams();
    $db     = $this->db;
    
    $db->select("keluarga.*")
        ->from("keluarga");
    $keluarga = $db->findAll();
    $arr_keluarga = [];
    foreach ($keluarga as $key => $value) {
        if (isset($value->nip) && !empty($value->nip)) {
          $arr_keluarga[$value->nip][] = $value;
        }
    }

    $db->select("karyawan.*")
        ->from("karyawan");
    $karyawan = $db->findAll();


    foreach ($karyawan as $key => $value) {
        if (isset($arr_keluarga[$value->nip]) && !empty($arr_keluarga[$value->nip])) {
          $value->keluarga = $arr_keluarga[$value->nip];
          foreach ($arr_keluarga[$value->nip] as $k1 => $v1) {
              if ($v1->jk==0) {
                  $jk = "Laki";
              }else{
                $jk = "Perempuan";
              }
              $data = array(
                "karyawan_id" => $value->id,
                "hubungan" => $v1->hubungan,
                "nik" => $v1->nik,
                "jenkel" => $jk,
                "nama" => $v1->nama_kel,
                "tempat_lahir" => $v1->tempat_lahir,
                "tanggal_lahir" => empty($v1->tgl_lahir) ? null : $v1->tgl_lahir,
              );

              $db->insert("r_keluarga",$data);
          }
        }
    }

    foreach ($karyawan as $key => $value) {
        if (!isset($value->keluarga)) {
            unset($karyawan[$key]);
        }
    }


    return successResponse($response, $karyawan);
});

$app->get('/site/migrasiJKKeluarga', function ($request, $response) {
   $params = $request->getParams();
    $db     = $this->db;
    
    $db->select("keluarga_jk.*")
        ->from("keluarga_jk");
    $keluarga = $db->findAll();
    $arr_keluarga = [];
    foreach ($keluarga as $key => $value) {
        $arr_keluarga[$value->nama] = $value->jk;
    }

    // print_die($arr_keluarga);

    $db->select("r_keluarga.*")
        ->from("r_keluarga");
    $r_keluarga = $db->findAll();


    foreach ($r_keluarga as $key => $value) {
        if (isset($arr_keluarga[$value->nama]) && !empty($arr_keluarga[$value->nama])) {
          if ($arr_keluarga[$value->nama]=="0") {
                $jk = "Perempuan";
              }else{
                $jk = "Laki";
              }
              $data = array(
                "jenkel" => $jk,
              );

              $db->update("r_keluarga",$data,["id"=>$value->id]);
        }
    }

   


    return successResponse($response, $r_keluarga);
});


$app->get('/site/cekEmail', function ($request, $response) {
    $params = $request->getParams();
    $db     = $this->db;
    
    // $mail = sendBlastMail("Pengajuan Izin","Icus","icus.yusron@gmail.com", "tes123");

    return successResponse($response, $mail);
});