app.controller("rjabatanCtrl", function($scope, Data, $rootScope) {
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
    $scope.is_standart = false;
    $scope.is_riwayat = false;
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
        Data.get("t_mutasi_karyawan/index", param).then(function(response) {
            $scope.displayed = response.data.list;
            tableState.pagination.numberOfPages = Math.ceil(
                response.data.totalItems / limit
            );
        });
        $scope.isLoading = false;
    };

    $scope.getKarf = function(search) {
        var data = {
            val: search
        };

        if (search != undefined && search.length >= 3) {
            Data.get("t_mutasi_karyawan/listKaryawan", data).then(function(response) {
                $scope.listKaryawan = response.data;
            });
        }
    }

    $scope.resetso_jab = function(search) {
        $scope.form.m_so_id = '';
        $scope.form.m_jabatan_id = '';
    }

    Data.get("t_mutasi_karyawan/listJabfilter").then(function(response) {
        $scope.listJabfilter = response.data;
    });

    $scope.cekriwayat = function(form) {
        $scope.is_riwayat = true;
        var data = {
            id: form.id,
        }
        $scope.is_standart = false;
        Data.get("t_mutasi_karyawan/ceklistKaryawan", data).then(function(response) {
            if (response.data != null) {
                $scope.riwayat = response.data;
            }
        });
    }

    $scope.getSO = function() {
        Data.get("t_mutasi_karyawan/listSO").then(function(response) {
            $scope.listSO = response.data;
        });
    }
    $scope.getSO();

    $scope.getJab = function() {
        Data.get("t_mutasi_karyawan/listJab").then(function(response) {
            $scope.listJab = response.data;
        });
    }
    $scope.getJab();

    $scope.listStdf = function(form) {
        $scope.is_standart = true;
        var data = {
            id: form.id,
        }
        Data.get("t_mutasi_karyawan/listStd", data).then(function(result) {
            $scope.listStd = result.data;
        });
        Data.get("t_mutasi_karyawan/KapasitasJab", data).then(function (result) {
            if(result.data.is_lebih == null){
                $scope.form.is_lebih = 'Belum diSetting';
            }else if(result.data.is_lebih == 1){
                $scope.form.is_lebih = 'Lebih dari 1 Orang';
            }else {
                $scope.form.is_lebih = 'Hanya 1 Orang';
            }        
        });
    }

    $scope.create = function(form) {
        $scope.is_edit = true;
        $scope.is_view = false;
        $scope.is_create = true;
        $scope.formtittle = "Form Tambah Data";
        $scope.form = {};
        $scope.is_standart = false;
        $scope.is_riwayat = false;
    };
    $scope.update = function(form) {
        $scope.is_edit = true;
        $scope.is_view = false;
        $scope.formtittle = "Edit Data : " + form.nama_karyawan;
        $scope.form = form;
        $scope.form.tgl_mulai = new Date(form.tgl_mulai);
        $scope.form.tgl_efektif_kerja = new Date(form.tgl_efektif_kerja);
        $scope.listStdf(form.m_jabatan_id);
        $scope.is_standart = true;
    };
    $scope.view = function(form) {
        $scope.is_edit = true;
        $scope.is_view = true;
        $scope.formtittle = "Lihat Data : " + form.nama_karyawan;
        $scope.form = form;
        $scope.form.tgl_mulai = new Date(form.tgl_mulai);
        $scope.form.tgl_efektif_kerja = new Date(form.tgl_efektif_kerja);
        $scope.listStdf(form.m_jabatan_id);
        $scope.is_standart = true;
        $scope.form.is_status = form.status;
    };
    $scope.savedraft = function(form, riwayat) {
        $scope.loading = true;
        var data = {
            form: form,
            status: 'Draft',
            riwayat: riwayat,
        }
        Data.post("t_mutasi_karyawan/save", data).then(function(result) {
            if (result.status_code == 200) {
                $rootScope.alert("Berhasil", "Data berhasil disimpan", "success");
                $scope.cancel();
            } else {
                $rootScope.alert("Terjadi Kesalahan", setErrorMessage(result.errors), "error");
            }
            $scope.loading = false;
        });
    };
    $scope.save = function(form, riwayat) {
        $scope.loading = true;
        $scope.form.tgl_mulai = $scope.form.tgl_mulai != undefined ? moment($scope.form.tgl_mulai).format('YYYY-MM-DD') : '';
        $scope.form.tgl_efektif_kerja = $scope.form.tgl_efektif_kerja != undefined ? moment($scope.form.tgl_efektif_kerja).format('YYYY-MM-DD') : '';
        var data = {
            form: form,
            status: 'SK',
            riwayat: riwayat,
        }
        Data.post("t_mutasi_karyawan/save", data).then(function(result) {
            if (result.status_code == 200) {
                $rootScope.alert("Berhasil", "Data berhasil disimpan", "success");
                $scope.cancel();
            } else {
                $rootScope.alert("Terjadi Kesalahan", setErrorMessage(result.errors), "error");
            }
            $scope.loading = false;
        });
    };
    $scope.cancel = function() {
        $scope.is_riwayat = false;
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
                row.is_deleted = 1;
                Data.post("t_mutasi_karyawan/hapus", row).then(function(result) {
                    $rootScope.alert("Berhasil", "Data berhasil dihapus permanen", "success");
                    $scope.cancel();
                });
            }
        });
    };

    /**
     * Ambil print dari server
     */
    $scope.print = function(value) {
        var param = {
            id_mutasi: value.id,
        };
        console.log(param);
        Data.get('site/base_url').then(function(response) {
            window.open(response.data.base_url + "api/t_mutasi_karyawan/print?" + $.param(param), "_blank");
        });
    };
});