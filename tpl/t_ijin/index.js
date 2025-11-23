app.controller("tijinCtrl", function($scope, Data, $rootScope, $uibModal, FileUploader, Upload) {
    /**
     * Inialisasi
     */
     var tableStateRef;
     $scope.formtittle = "";
     $scope.displayed = [];
     $scope.form = {};
     $scope.is_edit = false;
     $scope.is_view = false;
     $scope.is_create = false;
     $scope.loading = false;
     $scope.form.periode = {
        startDate: moment(), endDate: moment().add(1, 'day')
     };

     $scope.ismeridian = false;
  $scope.toggleMode = function() {
    $scope.ismeridian = ! $scope.ismeridian;
  };
    /**
     * End inialisasi
     */
     $scope.callServer = function callServer(tableState) {
        tableStateRef = tableState;
        $scope.isLoading = true;
        var offset = tableState.pagination.start || 0;
        var limit = tableState.pagination.number || 10;
        var param = {
            offset: offset,
            limit: limit
        };
        if (tableState.sort.predicate) {
            param["sort"] = tableState.sort.predicate;
            param["order"] = tableState.sort.reverse;
        }
        if (tableState.search.predicateObject) {
            param["filter"] = tableState.search.predicateObject;
        }
        Data.get("t_ijin/index", param).then(function(response) {
            $scope.displayed = response.data.list;
            tableState.pagination.numberOfPages = Math.ceil(
                response.data.totalItems / limit
                );
        });
        $scope.isLoading = false;
    };

    Data.get('m_struktur_organisasi/getSelectBagian').then(function(response) {
        $scope.listBagian = response.data;
    });
    Data.get('t_ijin/getJabatan').then(function(response) {
        $scope.listJabatan = response.data;
    });

    $scope.getKar= function(){
        Data.get("t_ijin/listKar").then(function (response) {
            $scope.listKar = response.data;
        });
    }
    $scope.getKar();

    $scope.getCuti= function(){
        if ($scope.form.karyawan== undefined) {
            $rootScope.alert("Terjadi Kesalahan", "Karyawan Kosong" ,"error");
            return;
        }
        Data.get("t_ijin/listCut",{karyawan_id:$scope.form.karyawan.id}).then(function (response) {
            $scope.listCut = response.data;
        });
        $scope.form.ijin = 'Sakit';
        $scope.form.file_ijin = undefined;
    }


    $scope.opsiIzin= function(){
        
    }

    $scope.listJabatanf= function(val){
        $scope.form.jabatan = val.nama_jabatan;
        $scope.form.sub_bagian = val.sub_bagian;
        $scope.form.m_cuti_id = undefined;
        if ($scope.form.karyawan!=undefined && $scope.form.is_cuti == 1) {
            $scope.getCuti();
        }
    }

    $scope.create = function(form) {
        $scope.is_edit = true;
        $scope.is_view = false;
        $scope.is_create = true;
        $scope.formtittle = "Form Tambah Data";
        $scope.form = {};
        $scope.form.periode = {
            startDate: moment(), endDate: moment().add(1, 'day')
        };
        $scope.form.ijin = "Sakit";
        $scope.form.is_cuti = '0';
        if ($scope.listKar.length > 0) {
            $scope.form.karyawan = $scope.listKar[0]; 
            $scope.listJabatanf($scope.form.karyawan);
        }
    };
    $scope.update = function(form) {
        $scope.is_edit = true;
        $scope.is_view = false;
        $scope.is_keterangan = false;
        $scope.formtittle = "Edit Data : " + form.nama_karyawan;
        $scope.form = form;
        $scope.form.jam = new Date(form.jam);
        $scope.form.periode = {
            endDate: new Date(form.tgl_selesai),
            startDate: new Date(form.tgl_mulai)
        };
        if ($scope.form.is_cuti == "1") {
            $scope.getCuti();
        }
        angular.forEach($scope.listCut, function(value, key) {
            if (form.m_cuti_id == value.id) {
                form.m_cuti_id = $scope.listCut[key];
            }
        });
    };
    $scope.tampil_keterangan = function(){
        $scope.is_keterangan = true;
    }
    $scope.view = function(form) {
        $scope.is_edit = true;
        $scope.is_view = true;
        $scope.formtittle = "Lihat Data : " + form.nama_karyawan;
        form.jam = new Date(form.jam);
        $scope.form = form;
        $scope.form.periode = {
            endDate: new Date(form.tgl_selesai),
            startDate: new Date(form.tgl_mulai)
        };
        angular.forEach($scope.listCut, function(value, key) {
            if (form.m_cuti_id == value.id) {
                form.m_cuti_id = $scope.listCut[key];
            }
        });
    };
    $scope.save = function(form) {
        $scope.loading = true;
        form.tgl = {};
        form.tgl.startDate = moment($scope.form.periode.startDate).format('DD-MM-YYYY');
        form.tgl.endDate = moment($scope.form.periode.endDate).format('DD-MM-YYYY');
        if (form.ijin == 'Pulang Lebih Awal' || form.ijin == 'Terlambat') {
            form.set_jam = moment(form.jam).format('DD-MM-YYYY hh:mm');
        }
        Data.post("t_ijin/save", form).then(function(result) {
            if (result.status_code == 200) {
                console.log(result);
                $rootScope.alert("Berhasil", "Data berhasil disimpan "+result.data.pesan_email, "success");
                $scope.cancel();
            } else {
                $rootScope.alert("Terjadi Kesalahan", setErrorMessage(result.errors) ,"error");
                /*$scope.form.periode = {
                    startDate: moment(), endDate: moment().add(1, 'day')
                };*/
            }
            $scope.loading = false;
        });
    };
    $scope.cancel = function() {
        $scope.is_edit = false;
        $scope.is_view = false;
        $scope.is_create = false;
        $scope.callServer(tableStateRef);
    };
    $scope.delete = function(row) {
        Swal.fire({
            title: "Peringatan ! ",
            text: "Apakah Anda Yakin Ingin Menghapus Permanen Data Ini",
            type: "warning",
            showCancelButton: true,
            confirmButtonColor: "#DD6B55",
            confirmButtonText: "Iya, di Hapus",
            cancelButtonText: "Tidak",
        }).then((result) => {
            if (result.value) {
                Data.post("t_ijin/hapus", row).then(function (result) {
                    $rootScope.alert("Berhasil", "Data berhasil dihapus permanen", "success");
                    $scope.cancel();
                });
            }
        });
    };



    // IMPORT 
    /**import*/
    $scope.uploadFiles = function (file, errFiles) {
        $scope.f = file;
        $scope.errFile = errFiles && errFiles[0];
        if (file) {
            Data.get('site/base_url').then(function (data) {
                file.upload = Upload.upload({
                    url: 'api/' + 't_ijin/import',
                    data: {
                        file: file
                    }
                });
                
                file.upload.then(function (response) {
                    var data = response.data;
                    if (data.status_code == 200) {
                        $rootScope.alert("Berhasil", "Data berhasil disimpan", "success");
                        $scope.cancel();                      
                    } else {
                        $rootScope.alert("Terjadi Kesalahan", setErrorMessage(response.errors), "error");
                        $scope.cancel();       
                    }
                });
            });
            $scope.isLoading = true;
        } else {
            $rootScope.alert("Terjadi Kesalahan", setErrorMessage(response.errors), "error");
            $scope.cancel();       
        }
        $scope.isLoading = true;
    };
});
