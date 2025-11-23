app.controller("msoCtrl", function($scope, Data, $rootScope) {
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
    $scope.show_list = true;
    $scope.show_chart = false;
    $scope.getChartV2 = function(){
        $('#div-chart2').html("");
        Data.get("m_struktur_organisasi/getChartV2").then(function(response) {
                $scope.datascource = response.data;
               
                var oc = $('#div-chart2').orgchart({
                  'data' : $scope.datascource,
                  'parentNodeSymbol': '',
                });
        });
    }
    $scope.getChartV2();
    $scope.getParent = function(){
        Data.get("m_struktur_organisasi/getListParent").then(function(response) {
            $scope.listParent = response.data;
        });
    }
    $scope.getParent();
    $scope.showData = function(tipe) {
        if (tipe == 'list') {
            $scope.show_list = true;
            $scope.show_chart = false;
        } else {
            $scope.show_list = false;
            $scope.show_chart = true;
        }
    }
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
        Data.get("m_struktur_organisasi/index", param).then(function(response) {
            $scope.displayed = response.data.list;
            tableState.pagination.numberOfPages = Math.ceil(response.data.totalItems / limit);
        });
        $scope.isLoading = false;
    };
    $scope.generate_kode = function() {
        Data.get("m_struktur_organisasi/generate_kode").then(function(result) {
            $scope.form.kode = result.kode;
        });
    }
    $scope.reset = function() {
        $scope.form = {};
        $scope.form.type = 'Organisasi';
    }
    $scope.reset();
    $scope.create = function(form) {
        $scope.is_edit = true;
        $scope.is_view = false;
        $scope.is_create = true;
        $scope.formtittle = "Form Tambah Data";
        $scope.generate_kode();
        $scope.reset();
    };
    $scope.update = function(form) {
        $scope.is_edit = true;
        $scope.is_view = false;
        $scope.formtittle = "Edit Data : " + form.kode;
        $scope.form = form;
    };
    $scope.view = function(form) {
        $scope.is_edit = true;
        $scope.is_view = true;
        $scope.formtittle = "Lihat Data : " + form.kode;
        $scope.form = form;
    };
    $scope.save = function(form) {
        $scope.loading = true;
        Data.post("m_struktur_organisasi/save", form).then(function(result) {
            if (result.status_code == 200) {
                $rootScope.alert("Berhasil", "Data berhasil disimpan", "success");
                $scope.cancel();
            } else {
                $rootScope.alert("Terjadi Kesalahan", setErrorMessage(result.errors), "error");
            }
            $scope.loading = false;
            $scope.getChartV2();
            $scope.getParent();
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
            Data.post("m_struktur_organisasi/saveStatus", row).then(function(result) {
                if (result.status_code == 200) {
                    $rootScope.alert("Berhasil", "Data berhasil dinonaktifkan", "success");
                    $scope.displayed.splice($scope.displayed.indexOf(row), 1);
                    $scope.cancel();
                } else {
                    $rootScope.alert("Terjadi Kesalahan", setErrorMessage(result.errors), "error");
                    $scope.cancel();
                }
            });
        }
    };
    $scope.restore = function(row) {
        if (confirm("Apa anda yakin akan MERESTORE item ini ?")) {
            row.is_deleted = 0;
            Data.post("m_struktur_organisasi/saveStatus", row).then(function(result) {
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
            Data.post("m_struktur_organisasi/delete", row).then(function(result) {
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
    /*$scope.getChart = function() {
        Data.get("m_struktur_organisasi/getChart").then(function(response) {
            Highcharts.chart('div-chart', {
                chart: {
                    height: 500, 
                    inverted: true
                },
                title: {
                    text: 'Struktur Organisasi'
                },
                series: [{
                    type: 'organization',
                    name: 'Highsoft',
                    keys: ['from', 'to'],
                    data: response.data.data,
                    levels: [{
                        level: 4,
                        color: '#359154',
                        height : 1,
                        width : 1,
                    }],
                    nodes: response.data.node,
                    colorByPoint: false,
                    color: '#007ad0',
                    dataLabels: {
                        color: 'white'
                    },
                    borderColor: 'white',
                    nodeWidth: 30
                }],
                tooltip: {
                    outside: true
                },
                exporting: {
                    allowHTML: true,
                    sourceWidth: 800,
                    sourceHeight: 600
                }
            });
        });
    }*/
    // $scope.getChart();
});