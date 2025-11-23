// PENDIDIKAN ======================================================================

app.controller('rPendidikanCtrl', function($scope, Data, $uibModalInstance, items, $rootScope) {
    $scope.show_list = true;
    $scope.is_loading = false;
    $scope.is_manfaat = false;
    $scope.form = {};
    $scope.form.show_table = items.show_table;
    $scope.list = function() {
        $scope.form = {};
        $scope.form.karyawan_id = items.karyawan_id;
        $scope.show_list = true;
    };
    /** Get riwayat */
    $scope.list_r_pendidikan = [];
    $scope.getRiwayat = function() {
        $scope.form.karyawan_id = items.karyawan_id;
        var param = {id:$scope.form.karyawan_id};
        Data.get('r_pendidikan/index', param).then(function(response) {
            $scope.list_r_pendidikan = response.data;
        });
    };
    $scope.getPendidikan = function() {
        Data.get('r_pendidikan/get_jenjang').then(function(response) {
            $scope.jenjang = response.data;
        });
    };
    $scope.getPendidikan();

    $scope.opened = {};
    $scope.toggle = function($event, elemId) {
        $event.preventDefault();
        $event.stopPropagation();
        $scope.opened[elemId] = !$scope.opened[elemId];
    };
    /** update riwayat */
    $scope.update = function(form) {
        $scope.show_list = false;
        $scope.form = form;
        $scope.form.tahun_lulus = new Date($scope.form.tahun_lulus);
        $scope.form.karyawan_id = items.karyawan_id;
    };
    /** hapus riwayat */
    
    if (items.show_table == false) {
        $scope.update(items);
    } else {
        $scope.getRiwayat();
    }
    /** End */
    /** save action */
    $scope.save = function() {
        $scope.is_loading = true;
        $scope.loading = true;
        let url = ($scope.form.id > 0) ? "/update" : "/create";
        Data.post('r_pendidikan' + url, $scope.form).then(function(result) {
            if (result.status_code == 200) {
                $rootScope.alert("Berhasil", "Data berhasil disimpan", "success");
                $scope.tutup();
            } else {
                $rootScope.alert("Terjadi Kesalahan", setErrorMessage(result.errors) ,"error");
            }
            $scope.loading = false;
        });
    };
    /** End */
    $scope.tutup = function() {
        $scope.karyawan_id = items.karyawan_id;
        $uibModalInstance.close($scope.karyawan_id);
    };
});


// KELUARGA ======================================================================

app.controller('rKeluargaCtrl', function($scope, Data, $uibModalInstance, items, $rootScope) {
    $scope.show_list = true;
    $scope.is_loading = false;
    $scope.is_edit = false;
    $scope.form = {};
    $scope.form.show_table = items.show_table;
    $scope.form.opsijenkel = items.opsijenkel;
    $scope.list = function() {
        $scope.form = {};
        $scope.form.karyawan_id = items.karyawan_id;
        $scope.jenkel.opsi = items.opsijenkel;
        form.karyawan_id = $scope.form.id;
        $scope.show_list = true;
    };
    /** Get riwayat */
    $scope.list_r_keluarga = [];
    $scope.getRiwayat = function() {
        $scope.form.karyawan_id = items.karyawan_id;
        var param = {id:$scope.form.karyawan_id};
        Data.get('r_keluarga/index', param).then(function(response) {
            $scope.list_r_keluarga = response.data;
        });
    };
    $scope.resetform = function(form){
        $scope.form = {};
        $scope.form.id = form.id;
        $scope.form.hubungan = form.hubungan;
        $scope.form.karyawan_id = items.karyawan_id;
        $scope.form.opsijenkel = items.opsijenkel;
    }
    $scope.resetformnikah = function(form){
        $scope.form.tgl_nikah_cerai = '';
        $scope.form.tgl_cerai_meninggal = '';
    }

    $scope.gantijk = function(form){
        if (form == 'Istri') {
            $scope.form.jenkel = 'Perempuan';
            $scope.jenkelopsi = 'Laki';
        }else if(form == 'Suami'){
            $scope.form.jenkel = 'Laki';
            $scope.form.jenkelopsi = 'Perempuan';
        }else {
            $scope.form.jenkelopsi = '';
        }
    }
    $scope.statushubungan = function(form){
        if (form == 'Anak') {
            $scope.form.status = 'Kandung';
        }
        if (form == 'Orang Tua') {
            $scope.form.status = 'Kandung';
        }
        if (form == 'Adik Kakak') {
            $scope.form.status = 'Kandung';
        }
    };

    $scope.getLahir = function() {
        Data.get('r_keluarga/tmpLahir').then(function(response) {
            $scope.listReg = response.data;
        });

        //get Pendidikan
        Data.get('r_keluarga/get_pendidikan').then(function(response) {
            $scope.listPdk = response.data;
        });
    };
    $scope.getLahir();
    $scope.opened = {};
    $scope.toggle = function($event, elemId) {
        $event.preventDefault();
        $event.stopPropagation();
        $scope.opened[elemId] = !$scope.opened[elemId];
    };
    /** update riwayat */
    $scope.update = function(form) {
        $scope.show_list = false;
        $scope.is_edit = true;
        $scope.form = form;
        $scope.form.karyawan_id = items.karyawan_id;
        $scope.form.hubungandis = form.hubungan;
        console.log($scope.form.hubungandis);
        $scope.form.tanggal_lahir = new Date(form.tanggal_lahir);
        $scope.form.tanggal_nikah = new Date(form.tanggal_lahir);
        $scope.form.tgl_nikah_cerai = new Date(form.tgl_nikah_cerai);
        $scope.form.tgl_cerai_meninggal = new Date(form.tgl_cerai_meninggal);
    };
    /** hapus riwayat */    
    if (items.show_table == false) {
        $scope.update(items);
    } else {
        $scope.getRiwayat();
    }
    /** End */

    /** save action */
     $scope.save = function() {
        $scope.loading = true;
        $scope.form.tanggal_nikah =  $scope.form.tanggal_nikah != undefined ? moment($scope.form.tanggal_nikah).format('YYYY-MM-DD') : '';
        $scope.form.tgl_nikah_cerai = $scope.form.tgl_nikah_cerai != undefined ? moment($scope.form.tgl_nikah_cerai).format('YYYY-MM-DD') : '';
        $scope.form.tanggal_lahir =  $scope.form.tanggal_lahir != undefined ? moment($scope.form.tanggal_lahir).format('YYYY-MM-DD') : '';
        $scope.form.tgl_cerai_meninggal =  $scope.form.tgl_cerai_meninggal != undefined ? moment($scope.form.tgl_cerai_meninggal).format('YYYY-MM-DD') : '';        
        $scope.form.tgl_meninggal =  $scope.form.tgl_meninggal != undefined ? moment($scope.form.tgl_meninggal).format('YYYY-MM-DD') : '';
        Data.post("r_keluarga/save", $scope.form).then(function(result) {
            if (result.status_code == 200) {
                $rootScope.alert("Berhasil", "Data berhasil disimpan", "success");
                $scope.tutup();
            } else {
                $rootScope.alert("Terjadi Kesalahan", setErrorMessage(result.errors) ,"error");
            }
            $scope.loading = false;
        });
    };
    /** End */
    $scope.tutup = function() {
        $scope.karyawan_id = items.karyawan_id;
        $uibModalInstance.close($scope.karyawan_id);
    };
});


// DIKLAT ======================================================================

app.controller('rDiklatCtrl', function($scope, Data, $uibModalInstance, items, $rootScope) {
    $scope.show_list = true;
    $scope.is_loading = false;
    $scope.form = {};
    $scope.form.show_table = items.show_table;
    $scope.form.tgl_diklat = {
        startDate: moment(),
        endDate: moment().add(1, 'M')
    };
    $scope.list = function() {
        $scope.form = {};
        $scope.form.karyawan_id = items.karyawan_id;
        $scope.show_list = true;
    };
    /** Get riwayat */
    $scope.list_r_diklat = [];
    $scope.getRiwayat = function() {
        $scope.form.karyawan_id = items.karyawan_id;
        var param = {id:$scope.form.karyawan_id};
        Data.get('r_diklat/index', param).then(function(response) {
            $scope.list_r_diklat = response.data;
        });
    };
    $scope.penyelenggara = function(val) {
        var param = {id:val.id};
        Data.get('r_diklat/penyelenggara_pelatihan', param).then(function(response) {
            $scope.form.penyelenggara = response.data.penyelenggara;
        });
    };
    $scope.getPelatihan = function() {
        Data.get('r_diklat/getpelatihan').then(function(response) {
            $scope.listPel = response.data;
        });
    };
    $scope.getPelatihan();
    $scope.opened = {};
    $scope.toggle = function($event, elemId) {
        $event.preventDefault();
        $event.stopPropagation();
        $scope.opened[elemId] = !$scope.opened[elemId];
    };
    /** update riwayat */
    $scope.update = function(form) {
        $scope.show_list = false;
        $scope.form = form;
        $scope.form.karyawan_id = items.karyawan_id;
        $scope.form.tgl_diklat = {
            startDate: new Date(form.tanggal_diklat),
            endDate: new Date(form.tanggal_selesai_diklat)
        };
    };
    /** hapus riwayat */    
    if (items.show_table == false) {
        $scope.update(items);
    } else {
        $scope.getRiwayat();
    }
    /** End */

    /** save action */
     $scope.save = function() {
        $scope.loading = true;     
        $scope.form.tgl_diklat.startDate = $scope.form.tgl_diklat.startDate != undefined ? moment($scope.form.tgl_diklat.startDate).format('YYYY-MM-DD') : '';
        $scope.form.tgl_diklat.endDate =  $scope.form.tgl_diklat.endDate != undefined ? moment($scope.form.tgl_diklat.endDate).format('YYYY-MM-DD') : '';
        Data.post("r_diklat/save", $scope.form).then(function(result) {
            if (result.status_code == 200) {
                $rootScope.alert("Berhasil", "Data berhasil disimpan", "success");
                $scope.tutup();
            } else {
                $rootScope.alert("Terjadi Kesalahan", setErrorMessage(result.errors) ,"error");
            }
            $scope.loading = false;
        });
    };
    /** End */
    $scope.tutup = function() {
        $scope.karyawan_id = items.karyawan_id;
        $uibModalInstance.close($scope.karyawan_id);
    };
});


// Hukuman ======================================================================

app.controller('rHukumanCtrl', function($scope, Data, $uibModalInstance, items, $rootScope) {
    $scope.show_list = true;
    $scope.is_loading = false;
    $scope.form = {};
    $scope.form.masa_berlaku = {
        startDate: moment(),
        endDate: moment().add(1, 'M')
    };
    $scope.form.tingkat = 'ringan';
    $scope.form.is_selama_karyawan = '1';
    $scope.form.show_table = items.show_table;
    $scope.list = function() {
        $scope.form = {};
        $scope.form.karyawan_id = items.karyawan_id;
        $scope.show_list = true;
    };
    /** Get riwayat */
    $scope.list_r_hukuman = [];
    $scope.getRiwayat = function() {
        $scope.form.karyawan_id = items.karyawan_id;
        var param = {id:$scope.form.karyawan_id};
        Data.get('r_hukuman/index', param).then(function(response) {
            $scope.list_r_hukuman = response.data;
        });
    };
    $scope.opened = {};
    $scope.toggle = function($event, elemId) {
        $event.preventDefault();
        $event.stopPropagation();
        $scope.opened[elemId] = !$scope.opened[elemId];
    };
    /** update riwayat */
    $scope.update = function(form) {
        $scope.show_list = false;
        $scope.form = form;
        $scope.form.karyawan_id = items.karyawan_id;
        $scope.form.tanggal_sk = new Date(form.tanggal_sk);
        $scope.form.masa_berlaku = {
            startDate: new Date(form.tanggal_mulai),
            endDate: new Date(form.tanggal_selesai)
        };
    };
    /** hapus riwayat */    
    if (items.show_table == false) {
        $scope.update(items);
    } else {
        $scope.getRiwayat();
    }
    /** End */

    /** save action */
     $scope.save = function() {
        $scope.loading = true;
        $scope.form.tanggal_sk = $scope.form.tanggal_sk != undefined ? moment($scope.form.tanggal_sk).format('YYYY-MM-DD') : '';
        $scope.form.masa_berlaku.startDate = $scope.form.masa_berlaku.startDate != undefined ? moment($scope.form.masa_berlaku.startDate).format('YYYY-MM-DD') : '';
        $scope.form.masa_berlaku.endDate = $scope.form.masa_berlaku.endDate != undefined ? moment($scope.form.masa_berlaku.endDate).format('YYYY-MM-DD') : '';
        
        Data.post("r_hukuman/save", $scope.form).then(function(result) {
            if (result.status_code == 200) {
                $rootScope.alert("Berhasil", "Data berhasil disimpan", "success");
                $scope.tutup();
            } else {
                $rootScope.alert("Terjadi Kesalahan", setErrorMessage(result.errors) ,"error");
            }
            $scope.loading = false;
        });
    };
    /** End */
    $scope.tutup = function() {
        $scope.karyawan_id = items.karyawan_id;
        $uibModalInstance.close($scope.karyawan_id);
    };
});


// Asuransi ======================================================================

app.controller('asuransiCtrl', function($scope, Data, $uibModalInstance, items, $rootScope) {
    $scope.show_list = true;
    $scope.is_loading = false;
    $scope.is_create = true;
    $scope.form = {};
    $scope.form.show_table = items.show_table;
    $scope.form.status = 'Aktif';
    $scope.list = function() {
        $scope.form = {};
        $scope.form.karyawan_id = items.karyawan_id;
        $scope.show_list = true;
    };
    $scope.getAsuransi = function() {
        Data.get('t_asuransi/get_m_asuransi').then(function(response) {
            $scope.listAsuransi = response.data;
        });
    };
    $scope.getAsuransi();

    $scope.selectAsuransi = function(val){
        $scope.is_manfaat = true;
        $scope.detManfaat = [
            {
                keterangan: "",
            }
        ];
        Data.post('m_asuransi' + '/detailMan', val).then(function(result) {
            $scope.detManfaat = [];
            angular.forEach(result.data.manfaat, function(val, key) {
                $scope.detManfaat[key] = val;
            });
        });
        $scope.form.nama = val.nama;
        $scope.form.nama_produk = val.nama_produk;
        $scope.form.nama_agen = val.nama_agen;
    }

    /** Get riwayat */
    $scope.list_asuransi = [];
    $scope.getRiwayat = function() {
        $scope.form.karyawan_id = items.karyawan_id;
        var param = {id:$scope.form.karyawan_id};
        Data.get('t_asuransi/index', param).then(function(response) {
            $scope.list_asuransi = response.data;
        });
    };
    $scope.opened = {};
    $scope.toggle = function($event, elemId) {
        $event.preventDefault();
        $event.stopPropagation();
        $scope.opened[elemId] = !$scope.opened[elemId];
    };
    /** update riwayat */
    $scope.update = function(form) {
        $scope.show_list = false;
        $scope.is_create = false;
        $scope.form = form;
        $scope.form.karyawan_id = items.karyawan_id;
        $scope.form.tgl_aktif_polis = new Date(form.tgl_aktif_polis);
        $scope.form.tgl_jatuh_tempo_polis = new Date(form.tgl_jatuh_tempo_polis);
    };
    /** hapus riwayat */    
    if (items.show_table == false) {
        $scope.update(items);
    } else {
        $scope.getRiwayat();
    }
    /** End */

    /** save action */
     $scope.save = function() {
        $scope.loading = true;
        $scope.form.tgl_aktif_polis =  $scope.form.tgl_aktif_polis != undefined ? moment($scope.form.tgl_aktif_polis).format('YYYY-MM-DD') : '';
        $scope.form.tgl_jatuh_tempo_polis = $scope.form.tgl_jatuh_tempo_polis != undefined ? moment($scope.form.tgl_jatuh_tempo_polis).format('YYYY-MM-DD') : '';
        Data.post("t_asuransi/save", $scope.form).then(function(result) {
            if (result.status_code == 200) {
                $rootScope.alert("Berhasil", "Data berhasil disimpan", "success");
                $scope.tutup();
            } else {
                $rootScope.alert("Terjadi Kesalahan", setErrorMessage(result.errors) ,"error");
            }
            $scope.loading = false;
        });
    };
    /** End */
    $scope.tutup = function() {
        $scope.karyawan_id = items.karyawan_id;
        $uibModalInstance.close($scope.karyawan_id);
    };
});


// Penghargaan ======================================================================

app.controller('rPenghargaanCtrl', function($scope, Data, $uibModalInstance, items, $rootScope) {
    $scope.show_list = true;
    $scope.is_loading = false;
    $scope.form = {};
    $scope.form.tanggal_pemberian = new Date();
    $scope.form.show_table = items.show_table;
    $scope.list = function() {
        $scope.form = {};
        $scope.form.karyawan_id = items.karyawan_id;
        $scope.show_list = true;
    };
    /** Get riwayat */
    $scope.list_r_penghargaan = [];
    $scope.getRiwayat = function() {
        $scope.form.karyawan_id = items.karyawan_id;
        var param = {id:$scope.form.karyawan_id};
        Data.get('r_penghargaan/index', param).then(function(response) {
            $scope.list_r_penghargaan = response.data;
        });
    };
    $scope.opened = {};
    $scope.toggle = function($event, elemId) {
        $event.preventDefault();
        $event.stopPropagation();
        $scope.opened[elemId] = !$scope.opened[elemId];
    };
    /** update riwayat */
    $scope.update = function(form) {
        $scope.show_list = false;
        $scope.form = form;
        $scope.form.karyawan_id = items.karyawan_id;
        $scope.form.tanggal_pemberian = new Date(form.tanggal_pemberian);
    };
    /** hapus riwayat */    
    if (items.show_table == false) {
        $scope.update(items);
    } else {
        $scope.getRiwayat();
    }
    /** End */

    /** save action */
     $scope.save = function() {
        $scope.loading = true;
        $scope.form.tanggal_pemberian = $scope.form.tanggal_pemberian != undefined ? moment($scope.form.tanggal_pemberian).format('YYYY-MM-DD') : '';
        Data.post("r_penghargaan/save", $scope.form).then(function(result) {
            if (result.status_code == 200) {
                $rootScope.alert("Berhasil", "Data berhasil disimpan", "success");
                $scope.tutup();
            } else {
                $rootScope.alert("Terjadi Kesalahan", setErrorMessage(result.errors) ,"error");
            }
            $scope.loading = false;
        });
    };
    /** End */
    $scope.tutup = function() {
        $scope.karyawan_id = items.karyawan_id;
        $uibModalInstance.close($scope.karyawan_id);
    };
});

// Pengembangan Diri ======================================================================

app.controller('pengembangandiriCtrl', function($scope, Data, $uibModalInstance, items, $rootScope) {
    $scope.show_list = true;
    $scope.is_loading = false;
    $scope.is_create = true;
    $scope.is_view = false;
    $scope.form = {};
    $scope.form.show_table = items.show_table;
    $scope.list = function() {
        $scope.form = {};
        $scope.form.karyawan_id = items.karyawan_id;
        $scope.show_list = true;
    };
    $scope.getJabatan = function() {
        Data.get('t_pengembangan_diri/get_m_jabatan').then(function(response) {
            $scope.listJabatan = response.data;
        });
    };
    $scope.getJabatan();

    $scope.showjob = function(val){
        var form ={
            id:val.id
        }
        Data.get('t_pengembangan_diri/get_jobdesk', form).then(function(response) {
            $scope.listjobdesk = response.data;
        });
    }
    $scope.semuakualifikasi = function(){
        Data.get('t_pengembangan_diri/get_jobdeskall').then(function(response) {
            $scope.listjobdeskkualifikasi = response.data;
            $scope.listjobdeskkualifikasi_det = response.data.detail;
            console.log($scope.listjobdeskkualifikasi_det);
        });
    }
    $scope.semuakualifikasi();
    /** Get riwayat */
    $scope.list_asuransi = [];
    $scope.getRiwayat = function() {
        $scope.form.karyawan_id = items.karyawan_id;
        var param = {id:$scope.form.karyawan_id};
        Data.get('t_pengembangan_diri/index', param).then(function(response) {
            $scope.list_asuransi = response.data;
        });
    };
    $scope.opened = {};
    $scope.toggle = function($event, elemId) {
        $event.preventDefault();
        $event.stopPropagation();
        $scope.opened[elemId] = !$scope.opened[elemId];
    };
    /** update riwayat */
    $scope.update = function(form) {
        $scope.show_list = false;
        $scope.is_create = false;
        $scope.form = form;
        $scope.form.karyawan_id = items.karyawan_id;
    };
    $scope.view = function(form) {
        $scope.is_view = true;
        $scope.show_list = false;
        $scope.is_create = false;
        $scope.form = form;
        $scope.form.karyawan_id = items.karyawan_id;
        
    };
    /** hapus riwayat */    
    if (items.show_table == false) {
        if (items.opsi == 'lihat') {
            $scope.view(items);
        }else {
            $scope.update(items);
        }
         $scope.showjob(items.jabatan_id);
    }  else {
        $scope.getRiwayat();
    }
    /** End */

    /** save action */
     $scope.save = function() {
        $scope.loading = true;
        Data.post("t_pengembangan_diri/save", $scope.form).then(function(result) {
            if (result.status_code == 200) {
                $rootScope.alert("Berhasil", "Data berhasil disimpan", "success");
                $scope.tutup();
            } else {
                $rootScope.alert("Terjadi Kesalahan", setErrorMessage(result.errors) ,"error");
            }
            $scope.loading = false;
        });
    };
    /** End */
    $scope.tutup = function() {
        $scope.karyawan_id = items.karyawan_id;
        $uibModalInstance.close($scope.karyawan_id);
    };
});

// Cek Pelatihan ======================================================================

app.controller('rModalCekPelatihan', function($scope, Data, $uibModalInstance, items, $rootScope) {
    $scope.list = items;
    /** End */
    $scope.tutup = function() {
        $uibModalInstance.close();
    };
});