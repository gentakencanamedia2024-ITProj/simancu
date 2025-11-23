app.controller("mjabatanCtrl", function($scope, Data, $rootScope) {
    /**
     * Inialisasi
     */
    var tableStateRef;
    var control_link = "m_jabatan";
    $scope.formtittle = "";
    $scope.displayed = [];
    $scope.form = {};
    $scope.is_edit = false;
    $scope.is_view = false;
    $scope.is_create = false;
    $scope.loading = false;
    $scope.is_detailjab = true;
    $scope.row={};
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
        Data.get("m_jabatan/index", param).then(function(response) {
            $scope.displayed = response.data.list;
            tableState.pagination.numberOfPages = Math.ceil(
                response.data.totalItems / limit
            );
        });
        $scope.isLoading = false;
    };

    Data.get("m_jabatan/listPelatihan").then(function (response) {
        $scope.listPelatihan = response.data;
    });
    $scope.generate_kode = function(){
      Data.get("m_jabatan/generate_kode").then(function(result){
        $scope.form.kode = result.kode;
      });
    }

    $scope.addDetail = function () {
        var val = $scope.detPekerjaan.length;
        var newKet = {
            keterangan: '',
        };
        $scope.detPekerjaan.push(newKet);
    };
    $scope.addDetailstd = function () {
        var val = $scope.detStandard.length;
        var newKetstd = {
            keterangan: '',
        };
        $scope.detStandard.push(newKetstd);
    };
    $scope.addDetailrk = function () {
        var val = $scope.detRkerja.length;
        var newKetrk = {
            keterangan: '',
        };
        $scope.detRkerja.push(newKetrk);
    };

    $scope.removeRow = function (paramindex, id) {
        if (id > 0) {
            if (confirm("Apa anda yakin akan MENGHAPUS PERMANENT item ini ?")) {
                Data.delete('m_jabatan/deleteDetail/' + id).then(function (result) {
                    if (result.status_code == 200) {
                        $rootScope.alert("Berhasil", "Data berhasil disimpan", "success");
                        $scope.detPekerjaan.splice(paramindex, 1);
                    } else {
                        $rootScope.alert("Terjadi Kesalahan", setErrorMessage(result.errors) ,"error");
                    }
                    $scope.loading = false;
                });
            }
        } else {
            var comArr = eval($scope.detPekerjaan);
            if (comArr.length > 1) {
                $scope.detPekerjaan.splice(paramindex, 1);
            } else {
                alert("Something gone wrong");
            }
        }
    };

    $scope.removeRowstd = function (paramindex, id) {
        if (id > 0) {
            if (confirm("Apa anda yakin akan MENGHAPUS PERMANENT item ini ?")) {
                Data.delete('m_jabatan/deleteDetailstd/' + id).then(function (result) {
                    if (result.status_code == 200) {
                        $rootScope.alert("Berhasil", "Data berhasil disimpan", "success");
                        $scope.detStandard.splice(paramindex, 1);
                    } else {
                        $rootScope.alert("Terjadi Kesalahan", setErrorMessage(result.errors) ,"error");
                    }
                    $scope.loading = false;
                });
            }
        } else {
            var comArr = eval($scope.detStandard);
            if (comArr.length > 1) {
                $scope.detStandard.splice(paramindex, 1);
            } else {
                alert("Something gone wrong");
            }
        }
    };
    $scope.removeRowrk = function (paramindex, id) {
        if (id > 0) {
            if (confirm("Apa anda yakin akan MENGHAPUS PERMANENT item ini ?")) {
                Data.delete('m_jabatan/deleteDetailrk/' + id).then(function (result) {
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
        $scope.generate_kode();
        $scope.form = {};
        $scope.form.is_lebih = 0;
        $scope.detPekerjaan = [
            {
                keterangan: "",
            }
        ];
        $scope.detStandard = [
            {
                keterangan: "",
                pelatihan: "",
            }
        ];
        $scope.detRkerja = [
            {
                keterangan: "",
            }
        ];
    };
    $scope.update = function(form) {
        $scope.is_edit = true;
        $scope.is_view = false;
        $scope.is_detailjab = false;
        $scope.formtittle = "Edit Data : " + form.kode;
        $scope.form = form;
        $scope.detPekerjaan = [
            {
                keterangan: "",
            }
        ];
        $scope.detStandard = [
            {
                keterangan: "",
                pelatihan: "",
            }
        ];
        $scope.detRkerja = [
            {
                keterangan: "",
            }
        ];
        Data.post(control_link + '/detailJab', form).then(function(result) {
          $scope.detPekerjaan = [];
          angular.forEach(result.data.pekerjaan, function(val, key) {
            $scope.detPekerjaan[key] = val;
          });

          $scope.detStandard = [];
          angular.forEach(result.data.standart, function(val, key) {
            $scope.detStandard[key] = val;
          });

          $scope.detRkerja = [];
          angular.forEach(result.data.rkerja, function(val, key) {
            $scope.detRkerja[key] = val;
          });
        });
        $scope.is_detailjab = true;        
    };
    $scope.view = function(form) {
        $scope.is_edit = true;
        $scope.is_view = true;
        $scope.is_detailjab = false;
        $scope.formtittle = "Lihat Data : " + form.kode;
        $scope.form = form;
        $scope.detPekerjaan = [
            {
                keterangan: "",
            }
        ];
        $scope.detStandard = [
            {
                keterangan: "",
                pelatihan: "",
            }
        ];
        $scope.detRkerja = [
            {
                keterangan: "",
            }
        ];
        Data.post(control_link + '/detailJab', form).then(function(result) {
          $scope.detPekerjaan = [];
          angular.forEach(result.data.pekerjaan, function(val, key) {
            $scope.detPekerjaan[key] = val;
          });

          $scope.detStandard = [];
          angular.forEach(result.data.standart, function(val, key) {
            $scope.detStandard[key] = val;
          });

          $scope.detRkerja = [];
          angular.forEach(result.data.rkerja, function(val, key) {
            $scope.detRkerja[key] = val;
          });
        }); 
        $scope.is_detailjab = true;
    };
    $scope.save = function(form, detPekerjaan, detStandard, detRkerja) {
        $scope.loading = true;
        var data = {
            form: form,
            detPekerjaan: detPekerjaan,
            detStandard: detStandard,
            detRkerja: detRkerja,
        }
        Data.post("m_jabatan/save", data).then(function(result) {
            if (result.status_code == 200) {
                $rootScope.alert("Berhasil", "Data berhasil disimpan", "success");
                $scope.cancel();
            } else {
                $rootScope.alert("Terjadi Kesalahan", setErrorMessage(result.errors) ,"error");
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
    $scope.trash = function(row) {
        if (confirm("Apa anda yakin akan MENGHAPUS item ini ?")) {
            row.is_deleted = 1;
            Data.post("m_jabatan/saveStatus", row).then(function(result) {
                if (result.status_code == 200) {
                    $rootScope.alert("Berhasil", "Data berhasil dinonaktifkan", "success");
                    $scope.displayed.splice($scope.displayed.indexOf(row), 1);
                    $scope.cancel();
                } else {
                    $rootScope.alert("Terjadi Kesalahan", setErrorMessage(result.errors) ,"error");
                    $scope.cancel();
                }
            });
        }
    };
    $scope.restore = function(row) {
        if (confirm("Apa anda yakin akan MERESTORE item ini ?")) {
            row.is_deleted = 0;
            Data.post("m_jabatan/saveStatus", row).then(function(result) {
                if (result.status_code == 200) {
                    $rootScope.alert("Berhasil", "Data berhasil direstore", "success");
                    $scope.displayed.splice($scope.displayed.indexOf(row), 1);
                    $scope.cancel();
                } else {
                    $rootScope.alert("Terjadi Kesalahan", setErrorMessage(result.errors), "error");
                    $scope.cancel();
                }
            });
        }
    };
    $scope.delete = function(row) {
        if (confirm("Apa anda yakin akan MENGHAPUS item ini ?")) {
            Data.post("m_jabatan/delete", row).then(function(result) {
                if (result.status_code == 200) {
                    $rootScope.alert("Berhasil", "Data berhasil dihapus permanen", "success");
                    $scope.displayed.splice($scope.displayed.indexOf(row), 1);
                    $scope.cancel();
                } else {
                    $rootScope.alert("Terjadi Kesalahan", setErrorMessage(result.errors), "error");
                    $scope.cancel();
                }
            });
        }
    };
});
