app.controller("tperformkerjaCtrl", function($scope, Data, $rootScope) {
    /**
     * Inialisasi
     */
    var tableStateRef;
    var control_link = "t_performa_kerja";
    $scope.formtittle = "";
    $scope.displayed = [];
    $scope.form = {};
    $scope.is_edit = false;
    $scope.is_view = false;
    $scope.is_create = false;
    $scope.is_update = false;
    $scope.loading = false;
    $scope.row={};
    $scope.form.periode = {
        startDate: moment(), endDate: moment().add(1, 'day')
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
        Data.get("t_performa_kerja/index", param).then(function(response) {
            $scope.displayed = response.data.list;
            tableState.pagination.numberOfPages = Math.ceil(
                response.data.totalItems / limit
            );
        });
        $scope.isLoading = false;
    };

    Data.get('t_performa_kerja/getJabatan').then(function(response) {
        $scope.listJabatan = response.data;
    });

    $scope.jumlahtotal= function(){
        $scope.form.total_semua = 0;
        angular.forEach($scope.detRkerja, function(value, key) {
            if (value.keterangan !== undefined) {
                if (value.bobot==undefined || value.bobot=='') {
                    value.bobot = 0;
                }
                if (value.nilai==undefined || value.nilai=='') {
                    value.nilai = 0;
                }
                value.nilai = parseInt(value.nilai);
                value.bobot = parseInt(value.bobot);
                value.total = parseInt(value.bobot) * parseInt(value.nilai);
                $scope.form.total_semua += parseInt(value.total);
            } else {
                value.bobot = 0;
                value.nilai = 0;
            }
        });
    }

    $scope.getKarf= function(search){
        var data = {
            val: search
        };

        if (search != undefined && search.length >= 3) {
            Data.get("t_performa_kerja/listKaryawan", data).then(function(response) {
                $scope.listKaryawan = response.data;
            });
        }
    }

    $scope.cekriwayat = function(form){
        $scope.is_riwayat = true;
        var data = {
            id: form.id,
        }
        Data.get("t_performa_kerja/ceklistKaryawan", data).then(function (response) {
            if (response.data != null) {
                $scope.form.jabatan_id = response.data.r_jabatan_id;
            }             
        });
        Data.post(control_link + '/detailJab', form).then(function(result) {
          $scope.detRkerja = [];
          angular.forEach(result.data.rkerja, function(val, key) {
            console.log(val);
            $scope.detRkerja[key] = val;
          });
        });
    }
    $scope.addDetailrk = function () {
        var val = $scope.detRkerja.length;
        var newKetrk = {
            keterangan: '',
        };
        $scope.detRkerja.push(newKetrk);
    };

    $scope.removeRowrk = function (paramindex, id) {
        if (id > 0) {
            if (confirm("Apa anda yakin akan MENGHAPUS PERMANENT item ini ?")) {
                Data.delete('t_performa_kerja/deleteDetailrk/' + id).then(function (result) {
                    if (result.status_code == 200) {
                        $rootScope.alert("Berhasil", "Data berhasil disimpan", "success");
                        $scope.detRkerja.splice(paramindex, 1);
                    } else {
                        $rootScope.alert("Terjadi Kesalahan", setErrorMessage(result.errors) ,"error");
                    }
                    $scope.loading = false;
                });
            }
        } else {
            var comArr = eval($scope.detRkerja);
            if (comArr.length > 1) {
                $scope.detRkerja.splice(paramindex, 1);
            } else {
                alert("Something gone wrong");
            }
        }
    };

    $scope.create = function(form) {
        $scope.is_edit = true;
        $scope.is_view = false;
        $scope.is_create = true;
        $scope.formtittle = "Form Tambah Data";
        $scope.form = {};
        $scope.form.periode = {
            startDate: moment(), endDate: moment().add(1, 'day')
        };
        $scope.detRkerja = [
            {
                keterangan: "",
            }
        ];
    };
    $scope.update = function(form) {
        $scope.is_edit = true;
        $scope.is_view = false;
        $scope.is_update = true;
        $scope.formtittle = "Edit Data : " + form.nama_karyawan;
        $scope.form = form;
        $scope.detRkerja = [
            {
                keterangan: "",
            }
        ];
        Data.post(control_link + '/detailRencana', form).then(function(result) {
          $scope.detRkerja = [];
          $scope.form.total_semua = 0;
          angular.forEach(result.data.rkerja, function(val, key) {
            $scope.detRkerja[key] = val;
            if (val.keterangan !== undefined) {
                if (val.bobot==undefined || val.bobot=='') {
                    val.bobot = 0;
                }
                if (val.nilai==undefined || val.nilai=='') {
                    val.nilai = 0;
                }
                val.nilai = parseInt(val.nilai);
                val.bobot = parseInt(val.bobot);
                val.total = parseInt(val.bobot) * parseInt(val.nilai);
                $scope.form.total_semua += parseInt(val.total);
            } else {
                value.bobot = 0;
                value.nilai = 0;
            }
          });
        });
        $scope.form.periode = {
            startDate: new Date(form.tgl_periode_awal),
            endDate: new Date(form.tgl_periode_akhir)
        };
    };
    $scope.view = function(form) {
        $scope.is_edit = true;
        $scope.is_view = true;
        $scope.formtittle = "Lihat Data : " + form.nama_karyawan;
        $scope.form = form;
        $scope.detRkerja = [
            {
                keterangan: "",
            }
        ];
        Data.post(control_link + '/detailRencana', form).then(function (result) {
            $scope.detRkerja = [];
            $scope.form.total_semua = 0;
            angular.forEach(result.data.rkerja, function (val, key) {
                $scope.detRkerja[key] = val;
                if (val.keterangan !== undefined) {
                    if (val.bobot == undefined || val.bobot == '') {
                        val.bobot = 0;
                    }
                    if (val.nilai == undefined || val.nilai == '') {
                        val.nilai = 0;
                    }
                    val.nilai = parseInt(val.nilai);
                    val.bobot = parseInt(val.bobot);
                    val.total = parseInt(val.bobot) * parseInt(val.nilai);
                    $scope.form.total_semua += parseInt(val.total);
                } else {
                    value.bobot = 0;
                    value.nilai = 0;
                }
            });
        });
        $scope.form.periode = {
            startDate: new Date(form.tgl_periode_awal),
            endDate: new Date(form.tgl_periode_akhir)
        };
    };
    $scope.save = function(form,detRkerja) {
        $scope.loading = true;

        form.periode.startDate = moment($scope.form.periode.startDate).format('DD-MM-YYYY');
        form.periode.endDate = moment($scope.form.periode.endDate).format('DD-MM-YYYY');
        var data = {
            form: form,
            detRkerja: detRkerja,
        }
        console.log(data);
        Data.post("t_performa_kerja/save", data).then(function(result) {
            if (result.status_code == 200) {
                $rootScope.alert("Berhasil", "Data berhasil disimpan", "success");
                $scope.cancel();
            } else {
                $rootScope.alert("Terjadi Kesalahan", setErrorMessage(result.errors) ,"error");
            }
            $scope.loading = false;
        });
        $scope.is_update = false;
    };
    $scope.cancel = function() {
        $scope.is_edit = false;
        $scope.is_view = false;
        $scope.is_create = false;
        $scope.callServer(tableStateRef);
    };
    $scope.delete = function(row) {
        if (confirm("Apa anda yakin akan MENGHAPUS item ini ?")) {
            Data.post("t_performa_kerja/delete", row).then(function(result) {
                $scope.displayed.splice($scope.displayed.indexOf(row), 1);
            });
        }
    };
    /**
     * Ambil print dari server
     */
    $scope.print = function(value) {
        var param = {
            id_rencana_kerja: value.id,
        };
        Data.get('site/base_url').then(function(response) {
            window.open(response.data.base_url + "api/t_performa_kerja/print?" + $.param(param), "_blank");
        });
    };
});
