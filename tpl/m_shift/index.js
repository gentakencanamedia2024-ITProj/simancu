app.controller("mshiftCtrl", function($scope, Data, $rootScope) {
    /**
     * Inialisasi
     */
    var tableStateRef;
    var control_link = "m_shift";
    $scope.formtittle = "";
    $scope.displayed = [];
    $scope.form = {};
    $scope.is_edit = false;
    $scope.is_view = false;
    $scope.is_create = false;
    $scope.loading = false;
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
        Data.get("m_shift/index", param).then(function(response) {
            $scope.displayed = response.data.list;
            tableState.pagination.numberOfPages = Math.ceil(
                response.data.totalItems / limit
            );
        });
        $scope.isLoading = false;
    };

    $scope.generate_kode = function(){
      Data.get("m_shift/generate_kode").then(function(result){
        $scope.form.kode = result.kode;
      });
    }

    // $scope.ismeridian = true;
    $scope.toggleMode = function() {
      $scope.ismeridian = ! $scope.ismeridian;
    };
    $scope.detNilai = [
        {
            persen: '',
            jam_mulai: '00',
            jam_selesai: '00',
        }
    ];

    $scope.addDetail = function () {
        var val = $scope.detNilai.length;
        var newDet = {
            jam_mulai: '00',
            jam_selesai: '00',
        };
        $scope.detNilai.push(newDet);
    };

    $scope.removeRow = function (paramindex, id) {
        if (id > 0) {
            if (confirm("Apa anda yakin akan MENGHAPUS PERMANENT item ini ?")) {
                Data.delete('m_shift/deleteDetail/' + id).then(function (result) {
                    if (result.status_code == 200) {
                        $rootScope.alert("Berhasil", "Data berhasil disimpan", "success");
                        $scope.detNilai.splice(paramindex, 1);
                    } else {
                        $rootScope.alert("Terjadi Kesalahan", setErrorMessage(result.errors) ,"error");
                    }
                    $scope.loading = false;
                });
            }
        } else {
            var comArr = eval($scope.detNilai);
            if (comArr.length > 1) {
                $scope.detNilai.splice(paramindex, 1);
            } else {
                alert("Something gone wrong");
            }
        }
    };

    $scope.getSO= function(){
        Data.get("m_shift/listSO").then(function (response) {
            $scope.listSO = response.data;
        });
    }
    $scope.getSO();

    $scope.listDepf = function(form){
      Data.get("m_shift/listDep", form).then(function(result){
        $scope.form.m_departemen_id = {};
        $scope.listDep = result.data;
      });
    }

    $scope.listUnkf = function(form){
      Data.get("m_shift/listUnk", form).then(function(result){
        $scope.form.m_unker_id = {};
        $scope.listUnk = result.data;
      });
    }

    $scope.kosongkan = function(){  
        $scope.form.m_so_id = {};
        $scope.form.m_departemen_id = {};
        $scope.form.m_unker_id = {};
    }

    $scope.create = function(form) {
        $scope.is_edit = true;
        $scope.is_view = false;
        $scope.is_create = true;
        $scope.formtittle = "Form Tambah Data";
        $scope.generate_kode();
        $scope.form = {};
        $scope.detNilai = [
            {
                jam_masuk: new Date(),
                jam_pulang: new Date(),
            }
        ];
    };
    $scope.update = function(form) {
        $scope.is_edit = true;
        $scope.is_view = false;
        $scope.formtittle = "Edit Data : " + form.kode;
        $scope.form = form;
        Data.post(control_link + '/detNilai', form).then(function(result) {
          $scope.detNilai = [];
          angular.forEach(result.data, function(val, key) {
            $scope.detNilai[key] = val;
            $scope.detNilai[key].jam_masuk = new Date(val.jam_masuk);
            $scope.detNilai[key].jam_pulang = new Date(val.jam_pulang);
          });
        });
    };
    $scope.view = function(form) {
        $scope.is_edit = true;
        $scope.is_view = true;
        $scope.formtittle = "Lihat Data : " + form.kode;
        $scope.form = form;
        Data.post(control_link + '/detNilai', form).then(function(result) {
          $scope.detNilai = [];
          angular.forEach(result.data, function(val, key) {
            $scope.detNilai[key] = val;
            $scope.detNilai[key].jam_masuk = new Date(val.jam_masuk);
            $scope.detNilai[key].jam_pulang = new Date(val.jam_pulang);
          });
        });
    };
    $scope.save = function(form, detNilai) {
        $scope.loading = true;
        angular.forEach(detNilai, function (value, key) {
            value.jam_masuk = value.jam_masuk;
            value.jam_pulang = value.jam_pulang;
        });
        var data = {
            form: form,
            detNilai: detNilai
        }
        Data.post("m_shift/save", data).then(function(result) {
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
            Data.post("m_shift/saveStatus", row).then(function(result) {
                $scope.displayed.splice($scope.displayed.indexOf(row), 1);
            });
        }
    };
    $scope.restore = function(row) {
        if (confirm("Apa anda yakin akan MERESTORE item ini ?")) {
            row.is_deleted = 0;
            Data.post("m_shift/saveStatus", row).then(function(result) {
                $scope.displayed.splice($scope.displayed.indexOf(row), 1);
            });
        }
    };
    $scope.delete = function(row) {
        if (confirm("Apa anda yakin akan MENGHAPUS item ini ?")) {
            Data.post("m_shift/delete", row).then(function(result) {
                $scope.displayed.splice($scope.displayed.indexOf(row), 1);
            });
        }
    };
});
